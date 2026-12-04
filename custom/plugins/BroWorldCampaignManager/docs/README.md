# BroWorldCampaignManager — 0.1.0
First vertical slice; not production-certified. Independent of BroWorldTheme. Target Shopware 6.7.2.2.

## Install
```bash
bash scripts/console.sh plugin:refresh
bash scripts/console.sh plugin:install --activate BroWorldCampaignManager
docker compose exec -T shopware bash -lc 'cd /var/www/html && bin/build-administration.sh && bin/build-storefront.sh'
bash scripts/console.sh theme:compile
bash scripts/console.sh cache:clear
docker compose exec -T shopware php custom/plugins/BroWorldCampaignManager/tests/domain.php
```
If already installed use plugin:update. Check build scripts in the image. Never delete the database. Test with administrator first; then restricted ACL roles. Unassign CMS placements before uninstalling; migration preserves data.

## Phase 1 — domain / DAL
Campaign is separate from discount; native promotion, sales channel, rule and customer-group foreign keys. Removing a referenced targeting entity deletes the campaign (deliberate fail-closed choice; consider soft archival before production). Variant and product ID arrays are bounded JSON for a first slice, not normalized DAL associations. Products can be missing and are filtered. A campaign belongs to one channel and placement. Time windows use UTC and an exclusive end. The admin UI is a basic CRUD with JSON fields, not a finished marketing dashboard. Admin API fields are not Store API aware.

## Phase 2 — selection
SQL filters placement, active, channel and date; stable priority then ID; at most 25 candidates and 12 products each. Context and promotion strategies evaluate further. Lower priority campaigns are fallbacks. Native sales-channel product repository applies product visibility; stock is the current local Shopware stock. Product lookup batched (max 300). Rule IDs are those already computed in SalesChannelContext, not a full cart-rule evaluator. Promotion visibility is not a guarantee of checkout discount. No direct ERP calls on the request path; existing ERP connector updates local stock. Freshness SLA and fail-closed stale-stock policy are not implemented. Candidate cap can exclude lower-priority eligible campaigns; operational limit for this slice.

## Phase 3 — CMS and cache
Place BroWorld campaign placement in Shopping Experiences, choose placement key e.g. homepage. Create two campaigns in marketing module, select sales channel, set priority, variants and optional products; publish layout. CMS resolver returns only placement, no personalized content. The browser requests private JSON from the same-origin storefront route; no-store response prevents shared caching of personalized data while the surrounding page remains cacheable. The fragment uses textContent and validated local links, no raw HTML, and fails closed on network errors. No public cache TTL/tag invalidation implemented; per-fragment load is the trade-off, measure request volume. No scheduled task needed for request-time dates.

## Phase 4 — experiment
HMAC bucket with stable ordering and configured weights for authenticated customer ID, no persistent anonymous identifier. Anonymous visitors get first variant. No analytics, consent-dependent tracking or frequency cap in this slice. This is deterministic allocation only, not a validated experiment platform. Weight edits can reassign users. No identifier or promotion code exposed. Review consent and legal requirements before enabling measurement.

## Phase 5 — security and tests
DAL permissions and admin ACL mapping; server-side eligibility; restricted payload; no direct arbitrary external URL. Verify ACL with non-admin API credentials, isolation across channels, anonymous/VIP, invalid dates, product visibility, deleted promotions, and response cache headers. Test date boundary, fallback, malformed JSON and max limit. Domain test included, not executed here; PHP lint, DI compilation, migrations, frontend builds and E2E still required. Admin form validates only basic fields; DAL-level write validation and audit/versioning are pending. Do not deploy as production-ready.

## ADRs / next phases
See [architecture decisions](architecture.md). Missing relative to the complete target: normalized variants/media/product associations, multiple promotions/channels, full localized editor, backend write validation, stock freshness/ERP events, Redis atomic caps, consent-aware signed tracking events, Messenger retries and analytics projections, dashboard, scheduling lifecycle events, cache tags/TTL, observability and integration/E2E.

## 0.2.0 — Lifecycle, reliable messaging and structured editor
This release supersedes the earlier JSON editor: repeatable variant fields and native product selects. Storage is still JSON. Added lifecycle projection and transactional outbox, minutely Shopware scheduled task, message handler and transactional inbox + daily analytics aggregation. Lifecycle state is observational, never used to decide storefront visibility. The reconciler observes current campaign configuration, not historical transitions missed during downtime or promotion eligibility. Outbox dispatch and mark-published are deliberately at-least-once; concurrent publishers may duplicate messages, inbox uniqueness protects projections. Logs are diagnostic, not exactly-once external delivery. Keep inbox entries as long as replay is possible; retention/cleanup remains a deployment decision. Use native Shopware async transport and configured retry/failure transport; verify actual routing locally.

Tracking tokens expire in 15 minutes, bind channel and context via HMAC, and generate one event ID per token and event type. A token is not proof of human view. Tracking endpoint defaults to HTTP 403 until a trusted server-side CMP integration sets the consent request attribute; there is deliberately no browser collection enabled in this release. Do not set consent from an arbitrary client header. No customer ID stored in statistics. Statistics CLI is for operators; UI dashboard and order attribution are pending.

### Update and run
```bash
bash scripts/console.sh plugin:refresh
bash scripts/console.sh plugin:update BroWorldCampaignManager
bash scripts/console.sh scheduled-task:register
bash scripts/console.sh scheduled-task:list
# Separate terminals, verify transport names first:
bash scripts/console.sh scheduled-task:run
bash scripts/console.sh messenger:consume async low_priority --time-limit=3600
bash scripts/console.sh bw:campaign:statistics
docker compose exec -T shopware php custom/plugins/BroWorldCampaignManager/tests/operations.php
```
Rebuild Administration/Storefront as above. Test transition boundaries, replay duplicate message, outbox interrupted after dispatch, worker downtime, consent-denied endpoint, and restricted editor ACL. Build/migrations/worker integration not executed here.

### Remaining
Redis frequency capping, public fragment TTL/tags, normalized media/variant/product associations, backend DAL write validator, ERP freshness and events, consent adapter and actual storefront tracking, rate limiting, dashboard, conversion attribution, translations, retention, observability and integration/E2E remain open. No production readiness claimed.

## 0.3.0 — Delivery and marketing measurement
Native optional statistical cookie bw-campaign-analytics, dedicated EN/DE/FR cookie text, server-side check at token issuance and ingestion, browser check immediately before sending. Verify the decorator and cookie configuration on the target Shopware version; a third-party CMP must map its consent to this cookie. Cookie is a user preference, not cryptographic proof or a legal compliance certification. No tracking before opt-in. The fragment sends a view when at least 50% intersects the viewport, and click on CTA; no dwell-time or bot guarantee. Tokens last 15 minutes. A context-level 60-event/minute limit applies before message dispatch. No IP-wide bot defence. The cap is an atomic reservation, not an observed impression, with UTC midnight reset; 0 unlimited. Capped campaigns are skipped without consent, and anonymous users use the current Shopware context token (not a durable cross-device identity). Redis is optional: BW_CAMPAIGN_REDIS_HOST, BW_CAMPAIGN_REDIS_PORT, BW_CAMPAIGN_REDIS_PASSWORD supplied to PHP environment, ext-redis required. Default is atomic database quota, not an automatic fallback from configured Redis. Redis failure fails closed for capped campaigns and tracking, avoiding inconsistent quotas. Keep one backend across replicas; switching backend resets effective counters. Redis must be private and authenticated; use suitable network security. Scheduled cleanup deletes expired DB buckets in bounded batches. Dashboard uses authenticated Admin API with bw_campaign:read ACL, top 200 campaign/variant rows across last 30 UTC days; CTR is clicks/impressions, not conversion rate. Test denied role, cookie revocation, expired tokens, concurrent requests, Redis outage, deduplication and dashboard output. Consent integration must be reviewed before production. Run existing domain and operations tests and rebuild both UIs after plugin:update. Remaining: normalized associations, write validation, ERP freshness, public TTL/cache tags, order attribution, retention, full translation, load and E2E validation. No runtime tests executed here.

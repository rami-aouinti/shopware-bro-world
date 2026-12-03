# Architecture decision records
## ADR-001 — independent plugin
Composition with Shopware core rather than theme coupling. Theme remains presentation; independent release and disable lifecycle. Trade-off: plugin coordination for CMS layouts.

## ADR-002 — native discounts and rules
Use native PromotionEntity and context rule IDs; separate marketing campaign identity. Avoid duplicate checkout logic. Cart-dependent rule guarantees require native cart evaluation; never promise a discount from banner eligibility.

## ADR-003 — bounded candidate selection
DAL prefilters and deterministic priority tie-break, context and promotion strategies then batch product lookup. A fixed cap controls query cost but may exclude fallback. Production should enforce a per-placement limit or implement bounded cursor pagination. JSON allows quick iteration; migrate to typed associations for advanced editing and integrity.

## ADR-004 — personalized fragment
Cached HTML contains only placement. Private same-origin endpoint evaluates current time and customer context. No global cache disable; trade-off is one backend call per placement and JavaScript dependency. Public-only fragments can later use cache tags and TTL bounded by next transition; never share personalized responses without explicit cache-key proof.

## ADR-005 — ERP
Use existing local product stock read path; avoid direct network calls. Next: versioned snapshot timestamps, freshness budget, retries and failure transport using existing ERP connector, out-of-order protection and invalidation events.

## ADR-006 — scheduler
No worker decides temporal visibility. Later add periodic transitions for notifications and warming with durable idempotency; detect missed transitions after downtime. Keep date evaluation authoritative.

## ADR-007 — deterministic assignment
HMAC keyed by server secret and customer ID plus campaign. Stable order, weighted buckets, no anonymous identifier. Freeze assignment configuration per experiment; measure only with appropriate consent. Statistical analysis separate.

## ADR-008 — future frequency cap
Atomic Redis check-and-increment with expiry in defined business timezone; distinguish reservation from observed impression, define outage behavior. No Redis dependency until implemented, fail closed for targeted capped campaigns.

## ADR-009 — future analytics
Separate ingest from read model. Validate signed campaign/variant token, rate limit, consent, deduplicate event ID transactionally with projection, use Messenger retry and failure transport. Order attribution verified server-side. Retention and deletion policy required. Avoid full event sourcing unless replay/audit requirements justify it.

## Acceptance / operational checks
Before release: plugin install/update on disposable Dockware DB; verify schema, ACL, admin builds, storefront route scope, anonymous vs logged-in, date boundaries, deleted promotion, unavailable products, cache isolation, fallback, malicious links, load tests and metrics. No runtime verification claimed.

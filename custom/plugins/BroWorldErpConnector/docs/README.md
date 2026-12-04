# BroWorldErpConnector

Statut : v0.3.0, import de stock unitaire avec ERP mock HTTP, journal et contrôle de version implémentés. Export commandes, prix, workers et administration restent à développer.

## Objectif métier
Échanger les données de commerce avec un ERP.

## Périmètre fonctionnel
Exporter commandes et statuts ; importer stocks et prix ; écran journal et relance ; adaptateur ERP simulé.

## Architecture Shopware
HttpClient, DAL, Symfony Messenger, ScheduledTask, order events, EntityDefinition pour sync log.

## Points senior à maîtriser et résoudre
Outbox si atomicité nécessaire, idempotency key par commande/version, timeout, retry borné, DLQ, réconciliation, ownership prix/stock, secrets et PII.

## Critères d'acceptation
Une commande exportée une seule fois côté ERP malgré retry ; panne simulée récupérable ; stock mis à jour sans écraser contenu PIM.

## Plan de réalisation
1. Vérifier les fonctionnalités natives et les points d'extension de la version cible.
2. Compléter le squelette existant ; définir les contrats et migrations nécessaires.
3. Implémenter le scénario nominal puis les erreurs, ACL et observabilité.
4. Ajouter tests unitaires, intégration et scénario de démonstration ; documenter installation, configuration et désinstallation.

## Questions d'entretien
- Pourquoi un plugin plutôt qu'une modification du Core ?
- Quels compromis et modes de panne sont propres à ce périmètre ?
- Comment prouver les critères d'acceptation et préparer une mise à jour Shopware ?

## Lot 2A — synchronisation de stock

Le mock HTTP local renvoie un snapshot absolu {sku, quantity, version}. Les options quantity/version sont exclusivement des paramètres de simulation ; un véritable ERP décide lui-même du stock et de la révision. Bearer local de démonstration ; pas de port publié pour le mock. Le client désactive les redirections et borne les délais. StockSnapshot valide le contrat. StockSynchronizer verrouille une ligne par SKU (SELECT FOR UPDATE), vérifie la révision puis modifie uniquement stock via product.repository. Depuis v0.3.0, les données métier de synchronisation utilisent le DAL ; seule la table de verrouillage utilise DBAL. Une transaction couvre le journal, l'état et l'écriture DAL sur la connexion partagée ; les effets externes d'éventuels subscribers ne sont pas transactionnels. Les SKU sont supposés stables et canoniques (respecter la casse exacte du catalogue). Le journal couvre les résultats métier, pas les erreurs HTTP/SQL qui font échouer la commande. Pas de promesse exactly-once. Ne pas utiliser en production avant de définir la propriété du stock, les réservations et la concurrence avec commandes ; ce verrou ne protège pas les autres writers Shopware.

## Tester
Sauvegarder d'abord la base et les assets non persistants avant toute recréation de Dockware. Pour éviter de recréer Shopware juste pour ses variables, les commandes de démonstration peuvent fournir BW_ERP_BASE_URL et BW_ERP_TOKEN via docker compose exec -e ; utiliser la même valeur ERP_MOCK_TOKEN que le mock. Démarrer uniquement le mock :
```bash
docker compose up -d --no-deps erp-mock
docker compose exec -T -e BW_ERP_BASE_URL=http://erp-mock:8080 -e BW_ERP_TOKEN=local-demo-only shopware bin/console plugin:refresh
docker compose exec -T -e BW_ERP_BASE_URL=http://erp-mock:8080 -e BW_ERP_TOKEN=local-demo-only shopware bin/console plugin:update BroWorldErpConnector
```
Si non installé, remplacer update par plugin:install --activate. Si inactif, activer. Choisir un SKU de test existant, non utilisé par des commandes réelles.
```bash
SKU=SW10001 # remplacer par un SKU de test exact
docker compose exec -T -e BW_ERP_BASE_URL=http://erp-mock:8080 -e BW_ERP_TOKEN=local-demo-only shopware bin/console bw:erp:stock:sync "$SKU" --quantity=42 --revision=1 --dry-run
docker compose exec -T -e BW_ERP_BASE_URL=http://erp-mock:8080 -e BW_ERP_TOKEN=local-demo-only shopware bin/console bw:erp:stock:sync "$SKU" --quantity=42 --revision=1
```
Relancer même commande => duplicate ; version 2 avec quantité 50 => applied ; version 1 => stale ; version 2 avec quantité 51 => conflict. Vérifier stock dans Admin et journal SQL. Ne pas relancer une ancienne version pour restaurer le stock : utiliser une révision supérieure. Le test autonome : docker compose exec -T shopware php custom/plugins/BroWorldErpConnector/tests/stock-snapshot.php. Migration non destructive, données techniques conservées à la désinstallation pour le moment. Aucun build administration requis. Aucun test runtime effectué par l'auteur.

## Entretien
Ich trenne den HTTP-Adapter von der fachlichen Synchronisation. Über den DAL aktualisiere ich nur den Lagerbestand. Mit einer Versionsnummer und einem transaktionalen Journal erkenne ich doppelte, veraltete und widersprüchliche Nachrichten. Für eine produktive Integration würde ich zusätzlich Bestandsreservierungen, Retry-Strategien, Monitoring und einen Abgleich mit dem ERP berücksichtigen.

## Correctif 0.2.1
Symfony Console réserve --version : utiliser --revision pour la révision du snapshot (le JSON ERP conserve la propriété version). Le tag console.command indique explicitement le nom pour l'enregistrement différé. Les variables ERP sont optionnelles au démarrage du conteneur DI ; le client refuse explicitement un appel non configuré. Aucun token par défaut n'est introduit dans le code PHP. Sur un conteneur Dockware existant, utiliser les variables explicites via docker compose exec -e comme ci-dessus, sans recréation. Le SKU doit correspondre exactement à un produit existant (par exemple SWDEMO10005.1 si présent).

## v0.3.0 — architecture DAL

- Core/Content : deux EntityDefinition, Entity et EntityCollection typées. Le compiler pass Shopware génère bw_erp_stock_record.repository et bw_erp_sync_entry.repository.
- StockRecord 1:N SyncEntry ; FK SQL avec RESTRICT, historique conservé. IDs BINARY(16), dates Shopware, index SKU/révision. Les champs métiers sont ApiAware(AdminApiSource) et WriteProtected(SYSTEM_SCOPE). Les champs de date natifs suivent les defaults Shopware. Ce ne sont pas des endpoints publics Store API ; aucune UI ACL personnalisée ni garantie d'immutabilité face à un administrateur qui possède les permissions de suppression.
- Repository : wrappers typés pour les trois repositories DAL, SQL isolé dans StockLockRepository. Le service métier ne contient aucun SQL et orchestre une transaction sur la connexion partagée. Une révision n'avance pas si le produit exact n'existe pas. Le contexte doit être live et system. Le contrôle de casse évite que deux variantes de casse du SKU soient appliquées à un même produit.
- Stock : DTO immuable, enum SyncOutcome et RevisionPolicy pure, testable sans Shopware.
- Migration additive : nouvelles tables bw_erp_stock_record, bw_erp_sync_entry, bw_erp_stock_lock. Les anciennes tables restent intactes comme archive, ne sont plus alimentées. Les données existantes sont recopiées avec des identifiants déterministes et la migration peut être relancée sans réécraser les nouvelles révisions. Ne pas rétrograder le plugin après migration sans plan de reprise. Sauvegarder la base avant update. Arrêter les anciens workers ERP si présents.
- Limites : pas d'atomicité avec des effets externes des événements DAL, verrouillage des imports ERP uniquement, pas du checkout. Aucun indexer ni test de charge ajouté. Les écritures techniques sont protégées au niveau des champs, une stratégie ACL UI et suppression reste à faire. Les erreurs infrastructure ne sont pas persistées dans le journal transactionnel.

### Validation v0.3.0
```bash
git pull origin main
bash scripts/console.sh plugin:refresh
bash scripts/console.sh plugin:update BroWorldErpConnector
bash scripts/console.sh cache:clear
bash scripts/console.sh debug:container bw_erp_stock_record.repository
bash scripts/console.sh debug:container bw_erp_sync_entry.repository
docker compose exec -T shopware php custom/plugins/BroWorldErpConnector/tests/revision-policy.php
docker compose exec -T shopware php custom/plugins/BroWorldErpConnector/tests/stock-snapshot.php
```
Utiliser un SKU existant et une révision supérieure à la dernière enregistrée. Vérifier applied, duplicate, stale, conflict, unknown_sku puis association et historique :
```sql
SELECT sku, revision, quantity FROM bw_erp_stock_record;
SELECT e.sku, e.revision, e.outcome, e.created_at, HEX(r.id) AS record_id
FROM bw_erp_sync_entry e JOIN bw_erp_stock_record r ON r.id=e.stock_record_id
ORDER BY e.created_at DESC;
```
Tests autonomes fournis ; migration, DI, hydratation et scénario transactionnel à valider dans Docker. Aucun build administration requis.

## v0.4.0 — phase 2 order export
Capture CheckoutOrderPlacedEvent sans appel HTTP dans le checkout. File durable bw_erp_order_export, DAL pour lectures, DBAL pour insert idempotent et claims atomiques (lease 120s). Réconciliation des commandes live créées depuis migration, batches de 200 ; pas d'export historique automatique. Ce n'est PAS une transactional outbox atomique avec la création native de commande : le scan répare la fenêtre après commit, sous réserve que la commande existe encore. Pas de garantie exactly-once. Le payload est figé avant le premier envoi ; il représente l'état lors du premier traitement, pas nécessairement l'instant de création. Export de données commerciales minimales, sans adresse ni email ; pas encore un contrat de fulfillment complet. Une seule exportation de création par commande, pas de mise à jour/annulation. Le mock persiste les hashes d'idempotence dans un volume ; simulation locale, pas un stockage transactionnel de production.
Messenger AsyncMessageInterface, tâche bw.erp.order_export toutes les 60s, publication manuelle et récupération des leases expirés. Les messages en double sont tolérés ; le publisher peut republier avant consommation. Retry métier 30/60/120/240 secondes au maximum 5 tentatives, HTTP 408/429/5xx/transport, autres erreurs en failed ; Retry-After pas encore pris en compte. DLQ métier = statut failed, relance manuelle avec payload inchangé. Les pannes de DB hors gestion métier peuvent utiliser le failure transport natif selon configuration Shopware. Aucun nouveau broker obligatoire. Pas de synchronisation automatique des stocks : mock sans flux incrémental réel.
### Démarrage
git pull origin main ; sauvegarder la DB ; docker compose up -d --no-deps erp-mock (recrée seulement le mock) ; plugin:refresh ; plugin:update BroWorldErpConnector ; cache:clear ; scheduled-task:register.
Dans chaque terminal worker, fournir BW_ERP_BASE_URL=http://erp-mock:8080 et BW_ERP_TOKEN=local-demo-only via docker compose exec -e si Shopware n'a pas été recréé. Exécuter scheduled-task:run puis messenger:consume async low_priority (vérifier les transports via debug:config framework messenger). Désactiver le worker admin pour un test CLI contrôlé si nécessaire, sans toucher aux autres installations. Commandes bw:erp:orders enqueue ORDER_UUID, publish, retry EXPORT_UUID. Ne pas utiliser de commandes clients réelles.
Tests autonomes tests/retry-policy.php. Vérifier la file SELECT HEX(id),HEX(order_id),status,attempts,last_error FROM bw_erp_order_export ; simuler ERP_MOCK_FAIL_ORDERS=1 docker compose up -d --no-deps erp-mock ; revenir à 0, relancer failed ; vérifier doublons et absence d'appel HTTP au checkout. Aucun test runtime effectué.

## v0.4.1 — native Messenger (supersedes v0.4.0 retry instructions)
Dedicated transports erp_async and erp_failed, Doctrine default connection, isolated per-transport failure_transport. Global Shopware async/failed unchanged. ExportOrderMessage no longer implements AsyncMessageInterface, explicit route only. Native retry 4 retries, 30s initial, multiplier 2, max 900s, jitter 0.1. FailureClassifier only classifies errors; no retry scheduler. Worker failure event after retry decision projects terminal failure; success projected inside handler. Publisher dispatch and queued status share a DB transaction **only if** Doctrine transport uses the same default DBAL connection. Run messenger:setup-transports before publication (avoid first-use DDL implicit commit). Verify this invariant in deployment; do not switch to AMQP without redesign. Pending orders are reconciled, queued/retrying are not republished. Native failure transport owns retries; never reset queued status manually. Historical failed entries become legacy_failed; bw:erp:orders retry-legacy EXPORT_UUID is only for those entries. Native retries use messenger:failed:retry --transport=erp_failed. Attempts counts lifetime claims, not retry stamps. Lease busy errors are retried; expired processing is recovered by Doctrine transport redelivery. A crash or failure of the projection listener can leave stale status, requiring operational reconciliation. Do not delete transport messages independently of business state.
Upgrade: stop old ERP workers and drain existing old ExportOrderMessage messages from async before upgrade (don't purge shared queue). Back up database. plugin:refresh, plugin:update, cache:clear, messenger:setup-transports erp_async erp_failed (if CLI accepts only one transport use separate calls), scheduled-task:register. Verify debug:config framework messenger and debug:messenger before publishing. Workers: scheduled-task:run; messenger:consume async low_priority; messenger:consume erp_async -vv with ERP environment variables. Test real demo order, publish twice, inspect stats and DB, simulate 503, inspect failed transport after 5 attempts, restore mock and retry. Existing legacy messages in async must be handled before upgrade; no automatic migration of serialized messages. No actual runtime validation performed. Atomic capture of native checkout remains outstanding.

## v0.5.0 — finalisation de la phase 2
Le subscriber checkout est remplacé par TransactionalOrderSubscriber sur PostWriteValidationEvent. Dans le code source Shopware 6.7.2.2, EntityWriteGateway::executeCommands déclenche cet événement à l'intérieur de RetryableTransaction, après les écritures. Le subscriber sélectionne les InsertCommand order live et écrit l'outbox via la même connexion DBAL, sans absorber les exceptions. L'échec de capture annule donc la création de commande DAL sous réserve de connexion partagée. Aucun appel HTTP ni dispatch lors de la capture. Ce point d'extension utilise les commandes DAL internes : tester lors des upgrades. Les écritures SQL directes hors DAL restent couvertes seulement par réconciliation. Aucun trigger. Le snapshot exporté reste construit au premier traitement. La disponibilité locale de l'outbox est désormais requise pour le checkout (choix cohérence plutôt que disponibilité en cas d'erreur locale).
StockPollTask toutes les 300 secondes envoie PollStockMessage vers erp_async, le handler lit GET /stocks et distribue un ImportStockSnapshotMessage par SKU. Contrat borné à 100 snapshots uniques, feed complet de démonstration, pas de pagination ni curseur ERP. Sans /data/stocks.json le feed est vide, pas de modification de stock automatique. Les duplicatas/stale des polls ne remplissent plus le journal ; les appels manuels continuent à journaliser. Conflits et SKU inconnus sont envoyés vers erp_failed sans retry, le journal conserve le résultat métier. Les polls suivants peuvent rencontrer à nouveau ces erreurs jusqu'à correction du feed ; ne pas laisser de fixture invalide permanente. Toutes les erreurs temporaires utilisent messenger.yaml existant ; aucun retry maison. Le stock reste un snapshot absolu de test, pas une gestion de réservations.
### Test local
Stopper/restart les workers après mise à jour. git pull ; docker compose up -d --no-deps erp-mock ; plugin:refresh ; plugin:update BroWorldErpConnector ; cache:clear ; scheduled-task:register. Vérifier debug:messenger et scheduled-task:list. Les anciens messages OrderExport restent compatibles. Exécuter tests/stock-feed.php en plus des trois tests existants.
Créer un fichier feed avec un SKU de démonstration existant et une révision supérieure à la dernière importée :
```bash
printf '%s\n' '{"items":[{"sku":"SWDEMO10005.1","quantity":86,"version":100}]}' | docker compose exec -T erp-mock sh -c 'cat > /data/stocks.tmp && mv /data/stocks.tmp /data/stocks.json'
bash scripts/console.sh bw:erp:stock:poll
```
Worker erp_async avec BW_ERP_BASE_URL et BW_ERP_TOKEN comme précédemment. Vérifier product.stock, bw_erp_stock_record et bw_erp_sync_entry. Rejouer le poll : pas de nouvelle écriture pour duplicate/stale. Retirer le feed après test : docker compose exec -T erp-mock rm -f /data/stocks.json. Tester 503 avec ERP_MOCK_FAIL_STOCKS=1 docker compose up -d --no-deps erp-mock, puis revenir à 0 avant relance native. Le scheduler peut produire de nouveaux polls pendant une panne ; les messages sont idempotents pour les snapshots, mais les polls ne sont pas coalescés.
Test capture atomique : créer une nouvelle commande et vérifier le dossier ERP avant publication (arrêter les workers et scheduler pour isoler). Le test de rollback réel nécessite une instance jetable et injection d'une erreur de capture ; ne pas casser les tables d'une boutique utilisée. Aucun test runtime de cette version n'a été exécuté par l'auteur. Phase 3 et 4 restent hors périmètre.

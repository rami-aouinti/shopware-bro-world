# BroWorldErpConnector

Statut : v0.2.1, import de stock unitaire avec ERP mock HTTP, journal et contrôle de version implémentés. Export commandes, prix, workers et administration restent à développer.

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

Le mock HTTP local renvoie un snapshot absolu {sku, quantity, version}. Les options quantity/version sont exclusivement des paramètres de simulation ; un véritable ERP décide lui-même du stock et de la révision. Bearer local de démonstration ; pas de port publié pour le mock. Le client désactive les redirections et borne les délais. StockSnapshot valide le contrat. StockSynchronizer verrouille une ligne par SKU (SELECT FOR UPDATE), vérifie la révision puis modifie uniquement stock via product.repository. Les tables techniques utilisent DBAL, pas d'Admin API. Une transaction couvre le journal, l'état et l'écriture DAL sur la connexion partagée ; les effets externes d'éventuels subscribers ne sont pas transactionnels. Les SKU sont supposés stables et canoniques (respecter la casse exacte du catalogue). Le journal couvre les résultats métier, pas les erreurs HTTP/SQL qui font échouer la commande. Pas de promesse exactly-once. Ne pas utiliser en production avant de définir la propriété du stock, les réservations et la concurrence avec commandes ; ce verrou ne protège pas les autres writers Shopware.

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

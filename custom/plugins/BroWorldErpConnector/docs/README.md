# BroWorldErpConnector

Statut : à implémenter. Ce document est le cahier des charges, pas une extension installable.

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
2. Créer le manifeste Composer, la classe Plugin et la configuration DI ; définir les contrats et migrations nécessaires.
3. Implémenter le scénario nominal puis les erreurs, ACL et observabilité.
4. Ajouter tests unitaires, intégration et scénario de démonstration ; documenter installation, configuration et désinstallation.

## Questions d'entretien
- Pourquoi un plugin plutôt qu'une modification du Core ?
- Quels compromis et modes de panne sont propres à ce périmètre ?
- Comment prouver les critères d'acceptation et préparer une mise à jour Shopware ?

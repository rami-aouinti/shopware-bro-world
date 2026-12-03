# BroWorldCustomerLoyalty

Statut : à implémenter. Ce document est le cahier des charges, pas une extension installable.

## Objectif métier
Gérer les points fidélité et récompenses.

## Périmètre fonctionnel
Ledger de points, niveaux, expiration, remboursement, solde client et administration.

## Architecture Shopware
Entités DAL, migrations, order state events, scheduled task, Store API, ACL.

## Points senior à maîtriser et résoudre
Ledger append-only, transaction et verrouillage, idempotence, prévention double dépense, annulations partielles, RGPD.

## Critères d'acceptation
Double événement ne crédite pas deux fois ; remboursement proportionnel ; accès limité au propriétaire.

## Plan de réalisation
1. Vérifier les fonctionnalités natives et les points d'extension de la version cible.
2. Créer le manifeste Composer, la classe Plugin et la configuration DI ; définir les contrats et migrations nécessaires.
3. Implémenter le scénario nominal puis les erreurs, ACL et observabilité.
4. Ajouter tests unitaires, intégration et scénario de démonstration ; documenter installation, configuration et désinstallation.

## Questions d'entretien
- Pourquoi un plugin plutôt qu'une modification du Core ?
- Quels compromis et modes de panne sont propres à ce périmètre ?
- Comment prouver les critères d'acceptation et préparer une mise à jour Shopware ?

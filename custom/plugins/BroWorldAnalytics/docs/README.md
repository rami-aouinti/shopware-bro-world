# BroWorldAnalytics

Statut : à implémenter. Ce document est le cahier des charges, pas une extension installable.

## Objectif métier
Créer un tableau de bord métier pour les commerçants.

## Périmètre fonctionnel
CA, commandes, panier moyen, top produits, filtres temporels et export.

## Architecture Shopware
DAL aggregations, module administration Vue, ACL, projections ou tables agrégées selon volume.

## Points senior à maîtriser et résoudre
Définir CA net/brut et remboursements, devises, timezone, cohérence éventuelle, index SQL, confidentialité.

## Critères d'acceptation
Totaux rapprochés des commandes ; accès par rôle ; performance sur dataset représentatif.

## Plan de réalisation
1. Vérifier les fonctionnalités natives et les points d'extension de la version cible.
2. Créer le manifeste Composer, la classe Plugin et la configuration DI ; définir les contrats et migrations nécessaires.
3. Implémenter le scénario nominal puis les erreurs, ACL et observabilité.
4. Ajouter tests unitaires, intégration et scénario de démonstration ; documenter installation, configuration et désinstallation.

## Questions d'entretien
- Pourquoi un plugin plutôt qu'une modification du Core ?
- Quels compromis et modes de panne sont propres à ce périmètre ?
- Comment prouver les critères d'acceptation et préparer une mise à jour Shopware ?

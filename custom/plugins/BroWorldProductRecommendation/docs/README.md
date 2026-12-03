# BroWorldProductRecommendation

Statut : à implémenter. Ce document est le cahier des charges, pas une extension installable.

## Objectif métier
Proposer des produits pertinents et disponibles.

## Périmètre fonctionnel
Cross-selling, catégorie, popularité, fallback et configuration par canal.

## Architecture Shopware
Cross-selling natif, DAL Criteria, page loaded events, cache et indexation.

## Points senior à maîtriser et résoudre
Visibilité, stock, prix et langue par canal ; cold start ; éviter profilage sans base légale, N+1, invalidation.

## Critères d'acceptation
Pas de produits invisibles ; fallback déterministe ; budget latence mesuré.

## Plan de réalisation
1. Vérifier les fonctionnalités natives et les points d'extension de la version cible.
2. Créer le manifeste Composer, la classe Plugin et la configuration DI ; définir les contrats et migrations nécessaires.
3. Implémenter le scénario nominal puis les erreurs, ACL et observabilité.
4. Ajouter tests unitaires, intégration et scénario de démonstration ; documenter installation, configuration et désinstallation.

## Questions d'entretien
- Pourquoi un plugin plutôt qu'une modification du Core ?
- Quels compromis et modes de panne sont propres à ce périmètre ?
- Comment prouver les critères d'acceptation et préparer une mise à jour Shopware ?

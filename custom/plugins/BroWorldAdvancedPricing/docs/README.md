# BroWorldAdvancedPricing

Statut : à implémenter. Ce document est le cahier des charges, pas une extension installable.

## Objectif métier
Appliquer des conditions tarifaires B2B personnalisées.

## Périmètre fonctionnel
Remises quantité, groupe client, périodes, règles et simulation panier.

## Architecture Shopware
Prix natifs, Rule Builder, CartDataCollector/CartProcessor, SalesChannelContext.

## Points senior à maîtriser et résoudre
Précision et arrondi devise, TVA, brut/net, priorités et cumul promotions, recalcul serveur, éviter N+1.

## Critères d'acceptation
Cas limite quantité, devise, TVA et promotions combinées ; prix cohérent panier/commande.

## Plan de réalisation
1. Vérifier les fonctionnalités natives et les points d'extension de la version cible.
2. Créer le manifeste Composer, la classe Plugin et la configuration DI ; définir les contrats et migrations nécessaires.
3. Implémenter le scénario nominal puis les erreurs, ACL et observabilité.
4. Ajouter tests unitaires, intégration et scénario de démonstration ; documenter installation, configuration et désinstallation.

## Questions d'entretien
- Pourquoi un plugin plutôt qu'une modification du Core ?
- Quels compromis et modes de panne sont propres à ce périmètre ?
- Comment prouver les critères d'acceptation et préparer une mise à jour Shopware ?

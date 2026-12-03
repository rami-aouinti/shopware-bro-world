# BroWorldTracking

Statut : squelette PHP/Composer créé ; fonctionnalités métier à implémenter. Ce document reste le cahier des charges.

## Objectif métier
Mesurer le parcours e-commerce via GA4 et GTM.

## Périmètre fonctionnel
view_item, select_item, add_to_cart, begin_checkout, purchase, search, wishlist et consentement.

## Architecture Shopware
Storefront JS, Twig, page events, cookie consent, dataLayer, configuration par canal.

## Points senior à maîtriser et résoudre
RGPD et consentement préalable selon besoin, aucune PII dans dataLayer, transaction_id pour déduplication, distinction commande/paiement, anti-bot et CSP.

## Critères d'acceptation
Aucun tracking non autorisé ; achat non dupliqué au refresh ; valeurs et devise correctes.

## Plan de réalisation
1. Vérifier les fonctionnalités natives et les points d'extension de la version cible.
2. Compléter le squelette existant ; définir les contrats et migrations nécessaires.
3. Implémenter le scénario nominal puis les erreurs, ACL et observabilité.
4. Ajouter tests unitaires, intégration et scénario de démonstration ; documenter installation, configuration et désinstallation.

## Questions d'entretien
- Pourquoi un plugin plutôt qu'une modification du Core ?
- Quels compromis et modes de panne sont propres à ce périmètre ?
- Comment prouver les critères d'acceptation et préparer une mise à jour Shopware ?

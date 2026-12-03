# BroWorldTheme

Statut : squelette PHP/Composer créé ; fonctionnalités métier à implémenter. Ce document reste le cahier des charges.

## Objectif métier
Personnaliser le storefront à partir d'une maquette client.

## Périmètre fonctionnel
Header, navigation, listing, PDP, CMS blocks, responsive et configuration couleurs/typographie.

## Architecture Shopware
Twig sw_extends et blocks, ThemeInterface, theme.json, SCSS, JS PluginManager, snippets.

## Points senior à maîtriser et résoudre
Éviter overrides complets, vérifier accessibilité clavier, XSS, cache par sales channel, compatibilité avec autres thèmes et mises à jour.

## Critères d'acceptation
Comparer mobile/desktop, contrôler LCP et navigation clavier, compiler le thème sans erreurs.

## Plan de réalisation
1. Vérifier les fonctionnalités natives et les points d'extension de la version cible.
2. Compléter le squelette existant ; définir les contrats et migrations nécessaires.
3. Implémenter le scénario nominal puis les erreurs, ACL et observabilité.
4. Ajouter tests unitaires, intégration et scénario de démonstration ; documenter installation, configuration et désinstallation.

## Questions d'entretien
- Pourquoi un plugin plutôt qu'une modification du Core ?
- Quels compromis et modes de panne sont propres à ce périmètre ?
- Comment prouver les critères d'acceptation et préparer une mise à jour Shopware ?

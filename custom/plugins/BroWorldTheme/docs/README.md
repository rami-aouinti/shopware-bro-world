# BroWorldTheme

Statut : première tranche 0.2.0 implémentée (ThemeInterface, Twig, SCSS, configuration et traductions). Compilation et validation visuelle à réaliser dans Dockware. CMS custom et JavaScript custom restent à implémenter.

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

## Installation locale
```bash
bash scripts/console.sh plugin:refresh
# Si déjà installé :
bash scripts/console.sh plugin:update BroWorldTheme
# Sinon :
bash scripts/console.sh plugin:install --activate BroWorldTheme
bash scripts/console.sh theme:refresh
```
Dans Administration > Sales Channels > Storefront > Theme, choisir BroWorldTheme et sauvegarder. Puis :
```bash
bash scripts/console.sh theme:compile
bash scripts/console.sh cache:clear
```
Le thème ne remplace ni checkout ni recherche native. Le logo textuel remplace uniquement le bloc image ; le lien natif reste intact. Le fabricant est ajouté au bloc nom sans remplacer le contenu parent. La configuration est héritée de Storefront ; couleur d'accent et rayon sont compilés par canal. Aucun build JS spécifique n'est requis pour cette tranche.

## Vérification manuelle
- Le thème apparaît dans l'administration et peut être assigné au canal.
- Compilation SCSS sans erreur ; page d'accueil, catégories, PDP, panier et checkout accessibles.
- Vérifier les cartes standard, le lien produit, wishlist, recherche, menus et clavier à 375/768/1440 px.
- Modifier la couleur et le rayon dans la configuration, sauvegarder et compiler.
- Revenir au thème natif avant désactivation ; ne pas supprimer la base.
- Vérifier les snippets EN/DE/FR selon les langues installées.
- Mesurer LCP et CLS sur une page catalogue avant/après ; aucune mesure revendiquée.

## Entretien — DE
Warum ThemeInterface? Damit Shopware die Erweiterung als Theme erkennt und einem Verkaufskanal zuweisen kann.
Warum Twig-Vererbung? Ich überschreibe gezielt einzelne Blöcke und behalte die Standardfunktionen bei. Dadurch reduziere ich Konflikte bei Updates.
Wie werden Styles konfiguriert? Über theme.json und SCSS-Variablen, die pro Theme-Konfiguration kompiliert werden.
Wie teste ich Updates? Durch Kompilierung, visuelle Regression und End-to-End-Tests für Suche, Warenkorb und Checkout.

Sources : https://developer.shopware.com/docs/guides/plugins/themes/

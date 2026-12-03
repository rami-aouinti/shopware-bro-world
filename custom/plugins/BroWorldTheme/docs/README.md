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

## Version 0.3.0 — CMS campaign banner

Un bloc Shopping Experiences de catégorie Text possède un slot content de type bw-campaign. L'éditeur peut saisir titre, description, texte du bouton et chemin interne. Les textes sont traités comme texte brut et échappés par Twig. Les liens ne sont rendus que s'ils correspondent à un chemin local ASCII simple (exemple /Navigation ou /account) ; les URLs externes, protocol-relative et caractères ambigus sont refusés. Pas de HTML brut, pas d'appel API, pas de requête DAL supplémentaire. Un resolver PHP sera utile pour une future version qui charge des médias ou produits via collect/enrich ; inutile pour ces champs statiques.

### Build
```bash
bash scripts/console.sh plugin:refresh
bash scripts/console.sh plugin:update BroWorldTheme
docker compose exec -T shopware bash -lc 'cd /var/www/html && bin/build-administration.sh'
bash scripts/console.sh theme:refresh
bash scripts/console.sh theme:compile
bash scripts/console.sh cache:clear
```
Le build Administration peut demander davantage de mémoire WSL2. Vérifier les logs ; ne pas prétendre que le composant est validé avant compilation.

Dans Content > Shopping Experiences, créer ou modifier une landing page, choisir Text > BroWorld campaign banner, glisser le bloc, configurer les champs, enregistrer et assigner le layout à une catégorie de test. Vérifier le rendu et les trois langues. Tester aussi un lien //example.com ou javascript:alert(1) : aucun CTA ne doit apparaître. Tester le texte contenant des balises : il doit rester du texte. Ne pas supprimer le bloc du plugin tant que des pages publiées l'utilisent.

### Senior interview
- Pourquoi séparer bloc et élément ? Le bloc organise les slots ; l'élément porte sa configuration et son rendu.
- Pourquoi aucun DAL resolver ? Les champs sont statiques ; ajouter des requêtes serait inutile. Pour une relation media, collect prépare les Criteria, enrich remplit le slot avec le résultat groupé.
- Wie entwickeln Sie eigene CMS-Elemente? Ich registriere Block und Element im Administration-CMS-Service, definiere die Konfiguration und rendere den Slot im Storefront mit Twig. Dabei achte ich auf sichere Ausgabe und vermeide unnötige Datenbankabfragen.

## 0.4.0 — Dynamic Product Showcase
Bloc Commerce avec sélection de 12 produits maximum et titre. L'administration stocke les IDs, pas les prix. ProductSelection valide les UUID, déduplique et borne la sélection. ProductShowcaseResolver collecte les Criteria par slot ; le moteur CMS de Shopware 6.7.2.2 utilise le repository SalesChannel lorsqu'il existe. ProductAvailableFilter avec VISIBILITY_ALL limite les produits actifs visibles dans le catalogue du canal. Le moteur natif calcule les prix ; enrich conserve l'ordre des IDs et ignore les produits absents. ProductSliderStruct réutilise un contrat natif sans créer de table. Twig réutilise les cartes standard.
Les critères avec associations et filtres ne sont pas forcément fusionnés entre slots : pas de recherche par produit, mais ne pas promettre une seule requête SQL pour toute la page. Le stock, les variantes et les règles de prix restent gérés par Shopware.
### Validation
Même build que 0.3.0. Dans Shopping Experiences > Commerce, ajouter BroWorld product showcase, sélectionner des produits, enregistrer et assigner le layout. Vérifier rechargement du formulaire, prix/devise, visibilité d'un produit désactivé ou limité à un autre canal, sélection vide, ordre et responsive. Le test autonome peut être exécuté via docker compose exec -T shopware php custom/plugins/BroWorldTheme/tests/product-selection.php. L'intégration et le build ne sont pas encore validés.
### Entretien
Mit collect() definiere ich die benötigten DAL-Criteria. Shopware lädt die Daten im Verkaufskanal-Kontext. Mit enrich() übertrage ich die Ergebnisse in den CMS-Slot. Dadurch verwende ich native Preisberechnung und Sichtbarkeitsregeln, statt eigene SQL-Abfragen oder Preise zu implementieren.

## 0.5.0 — Scheduled promotion banner

Le bloc bw-campaign accepte une promotion native facultative (Marketing > Promotions). Aucun nouveau schéma ni duplication des dates. Créer une promotion active, définir Valid from / Valid until, assigner le canal, puis sélectionner la promotion dans les paramètres du banner dans Shopping Experiences. Enregistrer et publier le layout. Sans promotion, les anciens banners restent statiques. Une référence invalide ou supprimée masque le banner.

CampaignBannerResolver collecte PromotionDefinition et salesChannels via DAL, puis enrich appelle CampaignVisibility. La période est [début, fin), avec dates absolues et comparaison côté serveur. Les codes privés et l'entité promotion ne sont jamais exposés dans le Struct. Les règles de panier, quotas et remises restent gérés par le moteur natif ; la visibilité ne garantit pas une réduction. Le rôle Administration doit pouvoir lire les promotions. Le bloc CMS externe peut conserver ses marges même lorsque le contenu est masqué.

### Cache et exploitation
La première implémentation privilégie la fraîcheur : CampaignCacheSubscriber applique private/no-store aux réponses contenant un banner lié (même masqué), via attribut de requête et marqueur HTML. Pas de Scheduled Task ni de worker nécessaire ; recalcul à chaque nouvelle requête non cachée. Purger les caches Shopware et CDN après déploiement, et après changement de layout si une ancienne page reste en cache. Vérifier les headers en production avec cache HTTP activé et CDN respectant no-store. Une page déjà ouverte ne change pas sans rechargement. Coût : perte du cache HTTP de la page concernée ; optimiser ultérieurement par TTL borné et invalidation ciblée, après mesures. Aucun timing garanti si une couche de cache ignore les directives.

### Installation et validation
Même build que 0.3.0, puis exécuter :

```bash
docker compose exec -T shopware php custom/plugins/BroWorldTheme/tests/campaign-visibility.php
bash scripts/console.sh cache:clear
```

Tester sans promotion, promotion inactive, avant début, au début, à expiration, dates nulles, promotion supprimée, canal différent, sauvegarde du sélecteur EN/DE/FR, puis deux requêtes successives avec cache HTTP activé autour de la transition. Contrôler Cache-Control: private, no-store et l'absence de code promotionnel dans les données CMS. Vérifier les pages sans banner lié restent cacheables. Tests d'intégration et compilation à effectuer dans Dockware.

### Entretien DE
Ich nutze die bestehende PromotionEntity statt einer eigenen Kampagnentabelle. Der CMS Resolver lädt die Aktion mit ihren Verkaufskanälen, prüft die zeitliche Gültigkeit und liefert nur die Sichtbarkeit. Für zeitabhängige Inhalte verhindere ich zunächst das HTTP-Caching der betroffenen Seite. Die Rabattberechnung bleibt vollständig bei Shopware.

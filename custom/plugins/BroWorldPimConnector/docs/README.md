# BroWorldPimConnector

Statut : à implémenter. Ce document est le cahier des charges, pas une extension installable.

## Objectif métier
Synchroniser les informations catalogue depuis un PIM.

## Périmètre fonctionnel
Importer SKU, descriptions, catégories, médias, variantes, attributs et traductions ; pagination et delta.

## Architecture Shopware
DAL upsert, Criteria, associations, MediaService, Messenger, ScheduledTask, mapping external ID.

## Points senior à maîtriser et résoudre
Mapping stable, curseur durable, batch, mémoire, variantes parent/enfant, héritage, médias SSRF, translations, indexation et conflits ERP.

## Critères d'acceptation
Réimport sans doublon ; reprise après page échouée ; variantes et langues conformes ; rejet des URLs privées.

## Plan de réalisation
1. Vérifier les fonctionnalités natives et les points d'extension de la version cible.
2. Créer le manifeste Composer, la classe Plugin et la configuration DI ; définir les contrats et migrations nécessaires.
3. Implémenter le scénario nominal puis les erreurs, ACL et observabilité.
4. Ajouter tests unitaires, intégration et scénario de démonstration ; documenter installation, configuration et désinstallation.

## Questions d'entretien
- Pourquoi un plugin plutôt qu'une modification du Core ?
- Quels compromis et modes de panne sont propres à ce périmètre ?
- Comment prouver les critères d'acceptation et préparer une mise à jour Shopware ?

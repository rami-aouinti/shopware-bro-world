# BroWorldImportExport

Statut : squelette PHP/Composer créé ; fonctionnalités métier à implémenter. Ce document reste le cahier des charges.

## Objectif métier
Fournir des imports et exports client personnalisés.

## Périmètre fonctionnel
CSV/Excel/JSON, mapping, aperçu dry-run, validation ligne, jobs asynchrones, rapports et historique.

## Architecture Shopware
DAL, Symfony Validator, Messenger, module Vue administration, ACL, stockage privé ; étudier Import/Export natif.

## Points senior à maîtriser et résoudre
Streaming, taille limite, CSV injection à l'export, fichiers malveillants, encodage, transactions par lot, concurrence, reprise.

## Critères d'acceptation
Dry-run sans mutation ; 10000 lignes testées ; erreurs téléchargeables ; accès non autorisé refusé.

## Plan de réalisation
1. Vérifier les fonctionnalités natives et les points d'extension de la version cible.
2. Compléter le squelette existant ; définir les contrats et migrations nécessaires.
3. Implémenter le scénario nominal puis les erreurs, ACL et observabilité.
4. Ajouter tests unitaires, intégration et scénario de démonstration ; documenter installation, configuration et désinstallation.

## Questions d'entretien
- Pourquoi un plugin plutôt qu'une modification du Core ?
- Quels compromis et modes de panne sont propres à ce périmètre ?
- Comment prouver les critères d'acceptation et préparer une mise à jour Shopware ?

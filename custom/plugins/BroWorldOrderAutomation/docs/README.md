# BroWorldOrderAutomation

Statut : à implémenter. Ce document est le cahier des charges, pas une extension installable.

## Objectif métier
Automatiser le traitement des commandes.

## Périmètre fonctionnel
Actions Flow Builder, notifications, webhooks signés, règles de statut et relance.

## Architecture Shopware
Flow Builder custom actions, StateMachineRegistry, Messenger, HttpClient.

## Points senior à maîtriser et résoudre
Transitions autorisées, prévention boucles, signature HMAC, replay protection, SSRF, retry et timeout.

## Critères d'acceptation
Webhook signé ; échec réessayé ; transition invalide rejetée ; aucune boucle.

## Plan de réalisation
1. Vérifier les fonctionnalités natives et les points d'extension de la version cible.
2. Créer le manifeste Composer, la classe Plugin et la configuration DI ; définir les contrats et migrations nécessaires.
3. Implémenter le scénario nominal puis les erreurs, ACL et observabilité.
4. Ajouter tests unitaires, intégration et scénario de démonstration ; documenter installation, configuration et désinstallation.

## Questions d'entretien
- Pourquoi un plugin plutôt qu'une modification du Core ?
- Quels compromis et modes de panne sont propres à ce périmètre ?
- Comment prouver les critères d'acceptation et préparer une mise à jour Shopware ?

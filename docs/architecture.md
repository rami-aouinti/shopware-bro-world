# Architecture et stratégie senior

Shopware est un monolithe modulaire extensible. Utiliser DAL, Symfony DI, événements, migrations, Store API, Admin API, SalesChannelContext et les contrats natifs. Ne jamais modifier vendor. Préférer la décoration à la duplication ; vérifier les points d'extension sur la version cible.

## Responsabilités

ERP = stock, prix de référence et exécution logistique ; PIM = contenu produit ; Shopware = panier, commandes et expérience commerciale. Définir les conflits et propriétaires par champ. Pour les intégrations, utiliser des messages asynchrones, clés d'idempotence, retries bornés, journal et reprise. Ne pas promettre exactement-once.

## Ordre

1. Theme, ERP, PIM, ImportExport, Tracking.
2. Pricing, Recommendation, Loyalty, OrderAutomation, Analytics.
3. Tests d'intégration, E2E, performance, audit sécurité et migration de version.

## Definition of done

Contrat métier, critères d'acceptation, migration réversible quand possible, ACL, validation, tests unitaires et intégration DAL, documentation install/update/uninstall, analyse de performance, journalisation sans secrets, compatibilité Shopware et démonstration reproductible. Évaluer les fonctionnalités natives avant de réimplémenter.

## Entretien

Expliquer en allemand : Ich erweitere Shopware über Plugins und native Schnittstellen, ohne den Core zu verändern. Bei externen Integrationen achte ich auf Datenhoheit, Idempotenz, Fehlerbehandlung und automatisierte Tests.

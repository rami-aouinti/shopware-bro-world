# BroWorld Shopware Commerce

Portfolio de développement Shopware 6 : boutique, administration et dix extensions métier. Les dix plugins disposent de squelettes PHP/Composer détectables par Shopware ; les fonctionnalités métier restent à implémenter. Ils ne sont pas activés automatiquement.

## Démarrage WSL2

Prérequis : Docker Desktop avec intégration WSL2, Docker Compose v2, Git, Bash. Prévoir idéalement 8 Go de RAM ou davantage. Cloner dans le système de fichiers Linux.

```bash
git clone https://github.com/rami-aouinti/shopware-bro-world.git
cd shopware-bro-world
bash scripts/start.sh
bash scripts/smoke.sh
```

- Boutique : http://localhost:8080
- Administration : http://localhost:8080/admin (identifiants de démonstration Dockware : admin / shopware).
- Mailpit : http://localhost:8025 (serveur SMTP interne mailpit:1025 ; configurer explicitement le mailer Shopware avant utilisation).
- Modifier .env pour changer le port ou la version.
- Logs : docker compose logs -f shopware
- Arrêt : bash scripts/stop.sh
- CLI : bash scripts/console.sh plugin:list

## Choix techniques

Dockware Shopware 6.7.2.2 est une version de développement explicitement documentée par Dockware, pas une affirmation de dernière version. L'image intègre PHP, serveur web et MySQL ; le Dockerfile la dérive. La base utilise un volume nommé et les plugins sont montés depuis Git. Les médias et autres modifications internes au conteneur ne sont pas garantis persistants après recréation. Ne pas utiliser cette configuration en production. Les services Redis, RabbitMQ, ERP et PIM sont prévus dans les lots d'intégration, pas encore activés.

Le script construit et démarre les conteneurs, attend leur disponibilité puis actualise la liste des plugins. Ne jamais utiliser down -v sans accepter la perte de données. En cas d'échec, consulter docker compose logs shopware. Le port publié est limité à localhost.

## Actualiser les plugins après un git pull

```bash
bash scripts/console.sh plugin:refresh
bash scripts/console.sh plugin:list
```

Aucun rebuild ni effacement de la base nécessaire. Les squelettes ne contiennent encore aucune fonctionnalité métier.

## Documentation

- [Architecture et roadmap](docs/architecture.md)
- [Index des plugins](docs/plugins.md)
- [Sources officielles Shopware](https://developer.shopware.com/docs/)
- [Dockware plugin development](https://docs.dockware.io/tutorials/quick-start-tutorials/developing-shopware-plugins)

## Validation

Le workflow vérifie la syntaxe shell et la configuration Compose ; le smoke test nécessite Docker. Aucun résultat de test runtime n'est revendiqué avant exécution.

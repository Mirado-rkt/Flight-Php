# Application de gestion de bibliothèque

Application web construite avec PHP, FlightPHP et SQLite. Elle permet de consulter les livres et les adhérents, ainsi que leurs fiches détaillées.

## Prérequis

- PHP 7.4 ou supérieur
- Composer
- L’extension PDO SQLite de PHP (`pdo_sqlite`)
- SQLite en ligne de commande, pour initialiser la base avec les fichiers SQL

Vérifiez les outils disponibles :

```sh
php -v
composer --version
php -m
sqlite3 --version
```

Dans la liste de `php -m`, vérifiez la présence de `PDO` et `pdo_sqlite`.

## Installation

Clonez le dépôt, puis placez-vous à la racine du projet :

```sh
git clone <URL_DU_DEPOT>
cd Flight-Php
```

Installez les dépendances PHP :

```sh
composer install
```

Initialisez la base SQLite avec le schéma et les données de démonstration :

```sh
sqlite3 database/bibliotheque.db ".read database/schema.sql"
sqlite3 database/bibliotheque.db ".read database/seed.sql"
```

Le chemin de la base est configuré dans `app/config/config.php`. Il pointe par défaut vers `database/bibliotheque.db`. Les commandes SQL peuvent être relancées : le schéma utilise `IF NOT EXISTS` et les données de démonstration `INSERT OR IGNORE`.

## Lancer le projet

Depuis la racine du dépôt, démarrez le serveur de développement :

```sh
composer start
```

Ouvrez ensuite [http://localhost:8000](http://localhost:8000). Arrêtez le serveur avec `Ctrl+C` dans le terminal.

Si le port 8000 est déjà utilisé, lancez directement le serveur PHP sur un autre port :

```sh
php -S localhost:8080 -t public
```

Puis ouvrez [http://localhost:8080](http://localhost:8080).

## Base de données

- `database/schema.sql` crée les tables et les index.
- `database/seed.sql` ajoute des données de démonstration pour les utilisateurs, adhérents, livres, exemplaires et emprunts.
- La base utilisée par l’application est `database/bibliotheque.db`.

Pour repartir d’une base neuve, sauvegardez d’abord les données à conserver, supprimez `database/bibliotheque.db`, puis relancez les deux commandes d’initialisation ci-dessus.

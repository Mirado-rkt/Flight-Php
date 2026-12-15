# Application de gestion de bibliothèque

Application web de gestion de bibliothèque construite avec PHP, FlightPHP et SQLite. Elle permet de gérer les livres, les adhérents, les commandes et les comptes utilisateurs. Les utilisateurs peuvent composer un panier, ajuster les quantités, puis envoyer leur commande.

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

## Comptes de démonstration

Les données de démonstration comprennent les comptes suivants. Le mot de passe initial est `password` pour chacun.

| Rôle | Adresse e-mail |
|---|---|
| Utilisateur | `aina.utilisateur@bibliotheque.test` |
| Gestionnaire | `miora.gestionnaire@bibliotheque.test` |
| Administrateur | `tovo.admin@bibliotheque.test` |
| Utilisateur | `koto.utilisateur@bibliotheque.test` |

En environnement de développement, la page de connexion propose aussi une connexion rapide. Elle est désactivée lorsque `APP_ENV=production`. Pour changer le mot de passe utilisé par cette connexion rapide, définissez `DEMO_PASSWORD` avant de lancer PHP.

## Envoi des e-mails

Aucun serveur SMTP n’est configuré dans le projet. En développement, les e-mails de vérification d’adresse et de réinitialisation de mot de passe sont simulés : après une demande valide, l’application affiche le lien à ouvrir. Les liens ne sont pas affichés lorsque `APP_ENV=production`. Il faut alors connecter un véritable service d’envoi d’e-mails pour délivrer les liens aux utilisateurs.

Les jetons de vérification d’adresse expirent après 24 heures. Ceux de réinitialisation du mot de passe expirent après une heure. Les demandes de réinitialisation sont limitées à trois par adresse et par heure.

## Fonctions inachevées et vérifications restantes

- L’envoi des e-mails est simulé en développement. Aucun transport SMTP ou fournisseur réel n’est configuré, donc les liens de vérification et de réinitialisation ne sont pas délivrés en production.
- Le réglage des notifications est mémorisé par compte, mais l’application n’a pas encore de système qui envoie des notifications.
- La traduction anglaise couvre les principaux libellés de navigation. Le reste des pages n’est pas encore intégralement traduit.
- Le test de coupure réseau pendant l’envoi du panier reste à faire dans les outils du navigateur. La revue des parcours sur téléphone et ordinateur reste également à effectuer par le binôme.
- Les tests fonctionnels des parcours de sécurité, des droits par rôle, de la restauration et des alertes n’ont pas encore été consignés comme exécutés. La reconstruction de `schema.sql` et `seed.sql` a été vérifiée séparément.
- Les numéros ETU sont à renseigner dans les tableaux d’avancement.

## Base de données

- `database/schema.sql` crée les tables et les index.
- `database/seed.sql` ajoute des comptes de démonstration, des adhérents, des livres et des commandes.
- La base utilisée par l’application est `database/bibliotheque.db`.

Pour repartir d’une base neuve, sauvegardez d’abord les données à conserver, supprimez `database/bibliotheque.db`, puis relancez les deux commandes d’initialisation ci-dessus.

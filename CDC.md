# Cahier des charges : application de gestion de librairie et commandes de livres

Travail en binôme · Décembre 2026 · ITUniversity

## 1. Contexte et objectif

Une librairie souhaite une application web pour gérer ses clients, son catalogue de livres (catégories, prix unitaire, stock) et ses commandes de livres. Le cadre permet aux utilisateurs de consulter le catalogue et de passer des commandes (une commande = une ou plusieurs lignes de commande), tandis que le personnel gère le catalogue, les clients et le suivi des commandes.


## 2. Organisation et consignes

- Le travail se fait en binôme : les deux membres participent à la recherche, à la conception et à la démonstration, et chacun sait présenter l'ensemble.
- Répondre à chaque piste en 3 à 5 lignes, avec au moins une source fiable.
- Justifier chaque choix technique (outil, méthode, bibliothèque).
- Appuyer toute valeur chiffrée (taille, contraste, durée de prêt, délai) sur une source citée.
- Signaler clairement les points laissés ouverts ou non résolus.

## 3. Rôles

- **Visiteur :** personne non connectée (accède uniquement aux pages d'inscription et de connexion ; redirigée vers `/connexion` pour les écrans protégés).
- **Utilisateur :** client/utilisateur connecté qui consulte le catalogue et les catégories en lecture seule (sans voir le stock), ajoute des livres à sa commande, crée et valide ses propres commandes, et ne peut consulter ou modifier que ses propres commandes.
- **Gestionnaire :** responsable de la librairie (CRUD livres avec prix/stock, catégories, clients ; traitement des commandes : consultation de toutes les commandes, passage au statut livré et annulation). Ne passe pas de commande.
- **Administrateur :** hérite des droits du gestionnaire (sans passer de commande) et gère les comptes utilisateurs et les rôles.


## 4. Fonctionnalités attendues

| Besoin | Fonctionnalités attendues | Pistes de recherche |
|---|---|---|
| Authentification | Inscription, connexion, déconnexion, réinitialisation du mot de passe, session ou jeton (JWT), vérification de l'adresse e-mail | Comment stocker un mot de passe en sécurité ? Pourquoi ne jamais le stocker en clair ? Session ou jeton : quelle différence ? |
| Autorisation | Quatre rôles, pages protégées, routes d'API protégées, droits par action, propriété des données (un adhérent ne voit que ses prêts) | Authentification et autorisation : quelle différence ? Où vérifier les droits ? Masquer un bouton suffit-il à protéger une action ? |
| Navigation | Menu principal adapté au rôle, une adresse par écran, fil d'Ariane, page d'accueil, page introuvable (404) | Que désigne une route ? Comment traiter une adresse inexistante ? Que voit un visiteur qui tape une adresse inexistante ? |
| Liste | Listes des adhérents, livres et prêts (tableau ou cartes) avec pagination, tri par colonne, recherche (titre, auteur, ISBN, nom) et filtres (catégorie, disponibilité, prêts en retard) | Pagination côté client ou côté serveur ? Comment trier et filtrer sans tout charger ? Que se passe-t-il avec 100 000 livres à afficher ? |
| Détail | Fiche détaillée d'un adhérent (ses prêts en cours et passés) ou d'un livre (disponibilité, historique des emprunts), actions possibles, retour vers la liste | En quoi consiste le problème N+1 ? Comment réagir à un identifiant inexistant ? Quelles données liées afficher sans ralentir la page ? |
| Formulaire | Création et modification (adhérent, livre, prêt) avec champs typés, validation, messages d'erreur, valeurs par défaut (ex. date de retour prévue), annuler et enregistrer | Où valider les données ? Qui valide en dernier : le client ou le serveur ? Comment éviter le double envoi ? Comment valider un ISBN ? |
| Suppression | Suppression avec confirmation, suppression logique, suppression définitive, corbeille, journal de l'action | Suppression logique ou définitive ? Que devient une donnée liée (un adhérent qui a des prêts, un livre déjà emprunté) ? Faut-il vraiment effacer la ligne en base ? |
| Tableau de bord | Indicateurs clés, un graphique, période choisie, alertes (prêts en retard), raccourcis vers les actions | Quels indicateurs pour ce métier ? Quels trois chiffres le responsable veut-il voir en premier ? Quel graphique pour quelle donnée ? |
| Profil et paramètres | Informations personnelles, changement de mot de passe, préférences, langue, notifications | Quelles modifications demandent une vérification supplémentaire ? Quelles modifications exigent de retaper le mot de passe ? |
| Retour utilisateur | Messages de succès et d'erreur, indicateur de chargement, état « liste vide », notifications | Quels états prévoir pour chaque écran ? Comment présenter une erreur sans détail technique ? Comment l'utilisateur sait-il qu'une action a réussi ? |


## 5. Données

Entités du modèle : `User`, `Member` (Client), `Category`, `Book` (avec `price` et `stock`), `Order` (statuts : `draft`, `validated`, `delivered`, `cancelled`) et `OrderLine` (avec `quantity`, `unit_price` copié au moment de la commande, et `line_total`). Une entité `AuditLog` (journal des actions) est possible en niveau avancé.

Un utilisateur (`User`) / client (`Member`) effectue plusieurs commandes (`Order`) ; une commande contient une ou plusieurs lignes (`OrderLine`) ; chaque ligne concerne un livre (`Book`) dont le prix unitaire est figé dans `unit_price` afin de préserver l'historique comptable même si le prix du livre évolue ensuite. Une catégorie (`Category`) regroupe plusieurs livres.

## 6. Design d'interface

| Besoin de design | Pistes de recherche |
|---|---|
| Comprendre l'utilisateur | Que désigne un persona (bibliothécaire, adhérent, responsable) ? Que désigne un parcours utilisateur (ex. enregistrer un prêt) ? |
| Structurer l'information | Comment organiser un menu ? Que montre un tri par cartes ? |
| Identité visuelle | Que contient une charte graphique ? |
| Mise en forme | Grille, échelle d'espacement, hiérarchie typographique : quelles pratiques courantes ? |
| Couleur et accessibilité | Quel contraste minimal recommandé ? Quelle taille pour une zone tactile ? Pourquoi ne pas signaler une information par la couleur seule ? |
| Composants cohérents | Que désigne un design system ? |
| Retour visuel et états | Quels états faut-il dessiner pour un composant (normal, survol, actif, désactivé, erreur, chargement, vide) ? |
| Prototyper et tester | Quels outils de maquette existent ? Comment mener un test avec peu d'utilisateurs ? |

## 7. Niveaux de réalisation

- **Niveau 1, socle :** inscription, connexion, rôles, gestion des adhérents (liste, détail, formulaire, suppression).
- **Niveau 2, complet :** livres et prêts, tri, recherche, filtres, tableau de bord, profil.
- **Niveau 3, avancé :** mot de passe oublié par e-mail, historique, corbeille, journal des actions.


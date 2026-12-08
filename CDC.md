# Cahier des charges : application de gestion de bibliothèque

Travail en binôme · Décembre 2026 · ITUniversity

## 1. Contexte et objectif

Une petite bibliothèque (communale, scolaire, associative ou universitaire) souhaite une application web pour gérer ses adhérents, ses livres et ses prêts. Le cadre est volontairement général : le binôme choisit un contexte concret (bibliothèque de quartier, bibliothèque d'école, médiathèque d'association, centre de documentation) et adapte les noms et les libellés.

Ce document fixe l'essentiel. Les détails sont à rechercher, à décider et à justifier par le binôme.

## 2. Organisation et consignes

- Le travail se fait en binôme : les deux membres participent à la recherche, à la conception et à la démonstration, et chacun sait présenter l'ensemble.
- Répondre à chaque piste en 3 à 5 lignes, avec au moins une source fiable.
- Justifier chaque choix technique (outil, méthode, bibliothèque).
- Appuyer toute valeur chiffrée (taille, contraste, durée de prêt, délai) sur une source citée.
- Signaler clairement les points laissés ouverts ou non résolus.

## 3. Rôles

- **Visiteur :** personne non connectée (peut éventuellement consulter le catalogue, à décider).
- **Utilisateur :** employé ou bénévole qui saisit les prêts et les retours.
- **Gestionnaire :** responsable de la bibliothèque (catalogue, adhérents, suivi de l'activité).
- **Administrateur :** responsable des comptes et des droits.

*À définir : les droits précis de chaque rôle, sous forme de tableau.*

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

### Règles propres à la bibliothèque (à décider et à justifier)

- Un livre peut-il être emprunté s'il n'est plus disponible ? Comment calculer la disponibilité (stock, exemplaires) ?
- Quelle durée de prêt standard, quel nombre maximal de prêts par adhérent, quelle gestion du retard ?
- Comment enregistrer un retour, et que se passe-t-il pour un livre perdu ou abîmé ?
- Un adhérent peut-il être suspendu ? Que devient son historique ?

## 5. Points de vigilance (pièges à éviter)

Chaque besoin s'accompagne d'erreurs fréquentes. Le binôme montre dans sa note de recherche comment il les évite.

| Besoin | Pièges à éviter |
|---|---|
| Authentification | Mot de passe en clair en base ; jeton sans date d'expiration ; erreur trop précise (« e-mail inconnu ») ; aucune limite de tentatives ; secret JWT écrit dans le code |
| Autorisation | Contrôle uniquement côté interface ; rôle envoyé par le client ; route d'API oubliée ; accès aux données d'autrui par l'identifiant ; trop de rôles à maintenir |
| Navigation | Même menu pour tous les rôles ; aucun retour arrière possible ; liens morts ; état perdu au rafraîchissement ; trop de niveaux à traverser |
| Liste | Tout charger d'un seul coup ; recherche à chaque frappe sans délai ; tri limité à la page courante ; liste vide sans message ; filtres perdus au retour |
| Détail | Identifiant inexistant non géré ; requêtes multiples pour une page (N+1) ; données sensibles exposées ; actions visibles sans droit ; lien impossible à partager |
| Formulaire | Validation côté client seulement ; message d'erreur vague ; double envoi du formulaire ; saisie perdue après une erreur ; trop de champs d'un coup |
| Suppression | Aucune confirmation ; données liées orphelines ; cascade mal maîtrisée ; suppression sans contrôle de droit ; restauration impossible |
| Tableau de bord | Trop d'indicateurs ; chiffres sans date ni source ; calculs lourds à chaque ouverture ; graphique inadapté aux données ; totaux différents de ceux des listes |
| Profil et paramètres | Mot de passe changé sans vérifier l'ancien ; rôle modifiable depuis le profil ; préférences perdues à la déconnexion ; e-mail modifié sans vérification ; paramètres éparpillés |
| Retour utilisateur | Erreur technique affichée telle quelle ; chargement sans fin ; message qui disparaît trop vite ; couleur seule pour signaler ; aucun retour après une action |

## 6. Données

Entités à prévoir : User, Member, Category, Book, Loan, LoanLine. Une entité AuditLog (journal des actions) est possible en niveau avancé.

Un adhérent effectue plusieurs prêts ; un prêt contient plusieurs lignes ; chaque ligne concerne un livre. Une catégorie regroupe plusieurs livres.

Point à trancher et à justifier : faut-il distinguer le livre (le titre) de l'exemplaire physique (une entité Copy) pour gérer plusieurs exemplaires d'un même titre ?

À produire : les attributs, les types, les clés, les contraintes et un schéma du modèle de données.

## 7. Design d'interface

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

## 8. Niveaux de réalisation

- **Niveau 1, socle :** inscription, connexion, rôles, gestion des adhérents (liste, détail, formulaire, suppression).
- **Niveau 2, complet :** livres et prêts, tri, recherche, filtres, tableau de bord, profil.
- **Niveau 3, avancé :** mot de passe oublié par e-mail, historique, corbeille, journal des actions.


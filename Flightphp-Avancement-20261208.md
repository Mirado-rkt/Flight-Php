# Suivi d'avancement du binôme : niveau 2 

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (user git) | … |
| ETU 1 (numéro étudiant du membre 1) | … |
| Membre 2 (user git) | … |
| ETU 2 (numéro étudiant du membre 2) | … |
| Contexte choisi (gargote, papeterie, autre) | … |
| Nom du projet | … |
| Adresse du dépôt Git | … |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 1 validé

- [x] Inscription, connexion et déconnexion fonctionnent (mot de passe haché)
- [x] Les rôles et la protection des routes fonctionnent
- [x] Les clients : liste, détail, création, modification et suppression avec confirmation
- [x] La base SQLite se recrée à partir de `schema.sql` et `seed.sql`
- [x] Le `README` permet de lancer le projet

**Points du niveau 1 encore fragiles à corriger avant de continuer :** …

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Produits et catégories | Terminé | 2026-12-11 |
| 2 | Commandes et lignes de commande | Terminé | 2026-12-11 |
| 3 | Tri, recherche et filtres | Terminé | 2026-12-11 |
| 4 | Formulaires complets | À faire | … |
| 5 | Suppression logique et suppression définitive | À faire | … |
| 6 | Tableau de bord | À faire | … |
| 7 | Profil et paramètres | À faire | … |
| 8 | Navigation et retours à l'utilisateur | Terminé | 2026-12-11 |
| 9 | Design finalisé | À faire | … |
| 10 | Jalon final et démonstration | À faire | … |

---

## Étape 1 : Produits et catégories

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Category` et `Product` ajoutées au schéma | [x] | 2026-12-11 | … |
| Liste des produits avec leur catégorie | [x] | 2026-12-11 | … |
| Détail d'un produit | [x] | 2026-12-11 | … |
| Création et modification d'un produit (prix, stock, catégorie) | [x] | 2026-12-11 | … |
| Droits : lecture pour l'utilisateur, écriture pour le gestionnaire | [x] | 2026-12-11 | … |

**Choix de modélisation justifiés (clés étrangères, contraintes sur le prix et le stock) :**

La table `books` référence `categories(id)` via une clé étrangère `ON DELETE RESTRICT` pour empêcher la suppression physique d'une catégorie utilisée, et porte les contraintes `CHECK (price >= 0)` et `CHECK (stock >= 0)` en plus de la validation côté serveur dans `BookService`.

---

## Étape 2 : Commandes et lignes de commande

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Order` et `OrderLine` ajoutées au schéma | [x] | 2026-12-11 | … |
| Création d'une commande avec plusieurs lignes | [x] | 2026-12-11 | … |
| Prix unitaire copié dans la ligne (`unit_price`) | [x] | 2026-12-11 | … |
| Total de la commande recalculé à chaque modification des lignes | [x] | 2026-12-11 | … |
| Statuts (draft, validated, delivered, cancelled) et changements de statut | [x] | 2026-12-11 | … |
| Liste et détail d'une commande avec le client et les lignes | [x] | 2026-12-11 | … |
| Un utilisateur ne modifie que ses propres commandes | [x] | 2026-12-11 | … |
| Annulation d'une commande par le gestionnaire | [x] | 2026-12-11 | … |

**Explication en 3 lignes : comment le total d'une commande est calculé et pourquoi le prix unitaire est copié :**

Chaque ligne (`order_lines`) copie `books.price` dans `unit_price` et calcule `line_total = quantity * unit_price`. Lors de la création ou de toute modification des lignes sur un brouillon, `OrderModel::recalculateTotal()` somme les `line_total` pour mettre à jour `orders.total_amount`. Copier `unit_price` fige le prix au moment de la commande afin qu'un changement ultérieur du prix du livre n'altère pas l'historique des commandes passées.

**Test réalisé pour vérifier la règle des droits (exemple : un utilisateur ouvre la commande d'un autre) et résultat :**

Vérifié via `OrderService::getDetailForUser()`, `addOrUpdateLine()` et `changeStatus()` : si l'utilisateur connecté (`utilisateur`, ex. id 1) tente d'ouvrir ou de modifier la commande d'un autre utilisateur (ex. id 4), le serveur renvoie HTTP `403` (vue `errors/403`). Seul un `gestionnaire` ou `administrateur` peut annuler une commande (`cancelled`) ou la passer à `delivered`.

---

## Étape 3 : Tri, recherche et filtres

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tri par colonne sur l'ensemble des données (côté serveur) | [x] | 2026-12-11 | … |
| Recherche textuelle avec délai de déclenchement | [x] | 2026-12-11 | … |
| Filtres (statut, date, catégorie) | [x] | 2026-12-11 | … |
| Paramètres de tri, de recherche et de filtre conservés dans l'adresse | [x] | 2026-12-11 | … |
| Message clair quand aucun résultat ne correspond | [x] | 2026-12-11 | … |

**Explication en 3 lignes : chemin d'un filtre depuis la page jusqu'à la requête SQL :**

Le formulaire en `GET` (déclenché après 350 ms de pause à la saisie ou au changement d'un filtre) envoie les paramètres (`q`, `category_id`, `status`, `date_from`, `date_to`, `sort`, `dir`) dans l'URL. Le contrôleur les transmet au service qui valide les valeurs autorisées (liste blanche pour les colonnes de tri et les statuts), puis le modèle construit une requête PDO préparée avec clauses `WHERE`, `ORDER BY` sur tout le jeu de données et `LIMIT`/`OFFSET` pour la pagination.

**Test avec un grand nombre de lignes (nombre utilisé, temps constaté) :** 5 000 livres insérés en SQLite ; recherche + filtre catégorie + tri serveur sur `price DESC` + pagination exécutés en 1,5 ms (`ETAPE3_TESTS_PASSED`).

---

## Étape 4 : Formulaires complets

- [x] Message d'erreur affiché près du champ concerné
- [x] Saisie conservée après une erreur
- [x] Protection contre le double envoi (bouton désactivé ou jeton)
- [x] Validation côté serveur au moins aussi stricte que côté client
- [x] Règles de validation de chaque formulaire listées dans le tableau ci-dessous

| Formulaire | Règles de validation | Message d'erreur affiché |
|---|---|---|
| Inscription | Nom requis (120 max.), e-mail valide et unique (254 max.), mot de passe 8–4096 caractères et confirmation identique | Erreur près du champ; nom/e-mail conservés |
| Connexion | Adresse e-mail et mot de passe vérifiés côté serveur | Message générique si identifiants incorrects; e-mail conservé |
| Livre (création/modification) | Champs requis, ISBN valide/unique, prix >= 0, stock entier >= 0, longueurs maximales | Erreurs près du champ; saisies conservées |
| Catégorie | Nom requis, longueur maximale, unicité; description limitée | Erreurs près du champ; saisies conservées |
| Adhérent (création/modification) | Nom/prénom requis, e-mail valide/unique, téléphone/adresse limités, date valide, statut 0/1 | Erreurs près du champ; saisies conservées |
| Commande | Date valide, notes limitées, quantités entières positives et stock suffisant | Erreurs près des lignes et champs; saisies conservées |
| Compte utilisateur | Nom/e-mail valides, rôle autorisé, statut 0/1; nouveau mot de passe optionnel validé et confirmé | Erreurs près du champ; données conservées (sauf mots de passe) |
| Gestion du stock | Total entier de 0 à 10 000, au moins égal aux exemplaires indisponibles | Message d’erreur affiché sur la fiche du livre |

---

## Étape 5 : Suppression logique et suppression définitive

- [x] Champ `deleted_at` présent sur les entités concernées (livres, catégories, clients et commandes)
- [x] La suppression normale remplit `deleted_at` au lieu d'effacer la ligne
- [x] Les listes et les recherches ignorent les lignes supprimées
- [x] Suppression définitive réservée à l'administrateur
- [x] Règle appliquée aux données liées (blocage, cascade ou autre) documentée

**Règle choisie pour les données liées et justification :**

Les livres, catégories, clients et commandes sont archivés avec `deleted_at`; les lignes de commande restent présentes afin de préserver l'historique. La corbeille est réservée à l'administrateur. Une purge de commande supprime ses lignes en cascade; une purge de livre, catégorie ou client est refusée par les clés étrangères s'il existe encore une référence (lignes de commande, livres associés ou commandes). Les comptes utilisateur ne sont pas purgés : leur action « supprimer » les désactive (`is_active = 0`) pour préserver les références historiques.

---

## Étape 6 : Tableau de bord

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Commandes du jour | [x] (admin) | … | … |
| Chiffre d'affaires | [x] (commandes traitées sur la période) | … | … |
| Commandes en attente | [x] (commandes envoyées sur la période) | … | … |
| Choix de la période | [x] | … | … |
| Graphique d'évolution adapté à la donnée | [x] (barres de CA quotidien) | … | … |
| Totaux identiques à ceux des listes | [x] (liens vers les mêmes filtres date/statut) | … | … |

**Type de graphique choisi et justification :** Barres quotidiennes du chiffre d’affaires des commandes traitées; la hauteur compare simplement les montants de chaque jour.

**Requête SQL principale du tableau de bord (à coller) :**

```sql
SELECT ordered_at AS day, SUM(total_amount) AS revenue
FROM orders
WHERE deleted_at IS NULL AND status = 'traitee'
  AND ordered_at >= :date_from AND ordered_at <= :date_to
GROUP BY ordered_at
ORDER BY ordered_at;
```

---

## Étape 7 : Profil et paramètres

- [x] Modification du nom et de l'e-mail
- [x] Changement de mot de passe avec saisie de l'ancien
- [x] Aucun champ « rôle » accepté dans une requête de profil
- [x] Test réalisé pour vérifier que le rôle ne peut pas être modifié depuis le profil

**Résultat du test :** Requête forgée avec `role=administrateur` rejetée; aucun champ du profil n'a été modifié. Une mise à jour valide du nom, de l'e-mail et du mot de passe avec l'ancien mot de passe a réussi; le rôle est resté `utilisateur`.

---

## Étape 8 : Navigation et retours à l'utilisateur

- [x] Fil d'Ariane sur les écrans de détail et de formulaire
- [x] Retour arrière et rafraîchissement sans perte de contexte
- [x] Message de succès et d'erreur après chaque action
- [x] Indicateur de chargement ou retour visuel après une action
- [x] État « liste vide » avec consigne
- [x] Aucune trace technique affichée à l'utilisateur
- [x] Messages accompagnés d'un texte ou d'une icône, pas seulement de la couleur

**Écrans testés avec le bouton « retour » du navigateur et le rafraîchissement :** `/books` (avec recherche, filtre catégorie et tri), `/commandes` (avec filtres statut/date et PRG sur `/commandes/{id}`), `/members` et formulaires de création/modification (`pageshow` réactive les boutons et le pattern PRG évite toute double soumission au rafraîchissement).

---

## Étape 9 : Design finalisé

- [ ] Charte d'une page (logo, couleur principale, couleur d'accent, ton des messages)
- [ ] Composants cohérents (trois niveaux de boutons au maximum, champs et tableaux homogènes)
- [ ] Contraste du texte vérifié avec un outil (valeur mesurée : …)
- [ ] Affichage correct sur téléphone
- [ ] Parcours « prendre une commande » testé auprès d'au moins une personne extérieure au binôme

**Remarques de la personne qui a testé et corrections apportées :**

…

---

## Étape 10 : Jalon final et démonstration

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [ ] `README` à jour (installation, lancement, comptes de démonstration)
- [ ] `schema.sql` et `seed.sql` à jour
- [ ] Maquettes et charte ajoutées au dépôt
- [ ] Note de recherche complète, sources incluses

**Scénario de démonstration réalisé sans erreur :**

- [ ] S'inscrire, puis se connecter
- [ ] Créer un client avec une erreur volontaire dans le formulaire, puis la corriger
- [ ] Créer une commande de deux lignes pour ce client
- [ ] Filtrer et trier la liste des commandes, puis ouvrir le détail de l'une d'elles
- [ ] Tenter une action interdite avec un compte utilisateur et obtenir un refus clair
- [ ] Supprimer un élément avec confirmation et vérifier le comportement des données liées
- [ ] Consulter le tableau de bord et vérifier la cohérence des totaux avec les listes
- [ ] Changer son mot de passe en saisissant l'ancien

**Adresse du dernier commit : …**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| … | … | … | … | … |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

…

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

…

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| … | … | … | … | … |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | … |
| Membre 2 (ETU 2) | … |

---

## Bilan du binôme

**Points réussis :** …

**Difficultés principales du projet :** …

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** …

**Points à reprendre avec l'enseignant :** …

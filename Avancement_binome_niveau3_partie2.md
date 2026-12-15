# Suivi d'avancement du binôme : niveau 3, partie 2 (confort et robustesse)

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (nom, prénom) | … |
| ETU 1 (numéro étudiant du membre 1) | … |
| Membre 2 (nom, prénom) | … |
| ETU 2 (numéro étudiant du membre 2) | … |
| Contexte choisi (gargote, papeterie, autre) | … |
| Nom du projet | … |
| Adresse du dépôt Git | … |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 3, partie 1 validée

- [ ] Mot de passe oublié fonctionnel (jeton expirant et à usage unique)
- [ ] Vérification de l'adresse e-mail fonctionnelle
- [ ] Journal des actions sensibles consultable par l'administrateur
- [ ] Historique des changements de statut visible dans le détail d'une commande
- [ ] Les tests de sécurité de la partie 1 sont réussis

**Points de la partie 1 encore fragiles à corriger avant de continuer :** …

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Corbeille et restauration | À faire | … |
| 2 | Alertes du tableau de bord | À faire | … |
| 3 | Préférences de l'utilisateur | À faire | … |
| 4 | Gestion de la perte de connexion | À faire | … |
| 5 | Contrôle qualité final | À faire | … |
| 6 | Jalon final du niveau 3 et démonstration | À faire | … |

---

## Étape 1 : Corbeille et restauration

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Écran de la corbeille (éléments dont `deleted_at` est rempli) | [x] | 2026-12-15 | ETU à renseigner |
| Restauration d'un élément | [x] | 2026-12-15 | ETU à renseigner |
| Suppression définitive depuis la corbeille, réservée à l'administrateur | [x] | 2026-12-15 | ETU à renseigner |
| Restauration et suppression définitive écrites dans le journal | [x] | 2026-12-15 | ETU à renseigner |
| Règle appliquée aux données liées lors d'une restauration | [x] | 2026-12-15 | ETU à renseigner |

**Règle retenue pour les données liées (exemple : restaurer un client restaure-t-il ses commandes ?) et justification :**

…

**Question à trancher et réponse du binôme : faut-il vider la corbeille automatiquement après un certain délai ? Pourquoi ?**

…

---

## Étape 2 : Alertes du tableau de bord

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Alerte de stock bas, avec un seuil défini | [x] | 2026-12-15 | ETU à renseigner |
| Alerte de commandes en retard | [x] | 2026-12-15 | ETU à renseigner |
| Alertes affichées avec un texte et une icône, pas la couleur seule | [x] | 2026-12-15 | ETU à renseigner |
| Lien de chaque alerte vers la liste filtrée correspondante | [x] | 2026-12-15 | ETU à renseigner |
| Calcul des alertes réalisé côté base de données | [x] | 2026-12-15 | ETU à renseigner |

**Définitions retenues :**

- Seuil de stock bas (valeur fixe ou propre à chaque produit) : Valeur fixe de 5 unités, incluse.
- Critère d'une commande en retard : Commande non supprimée au statut `envoyee`, datée d'au moins 7 jours.

**Requête SQL de l'alerte de stock bas (à coller) :**

```sql
SELECT b.id, b.title, b.stock, c.name AS category_name
FROM books b
JOIN categories c ON c.id = b.category_id AND c.deleted_at IS NULL
WHERE b.deleted_at IS NULL AND b.stock <= 5
ORDER BY b.stock ASC, b.title ASC;
```

---

## Étape 3 : Préférences de l'utilisateur

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table des préférences (par exemple `UserPreference`) ajoutée au schéma | [x] | 2026-12-15 | ETU à renseigner |
| Choix de la langue (au moins deux langues pour les libellés principaux) | [x] | 2026-12-15 | ETU à renseigner |
| Activation et désactivation des notifications | [x] | 2026-12-15 | ETU à renseigner |
| Préférences enregistrées côté serveur | [x] | 2026-12-15 | ETU à renseigner |
| Préférences retrouvées après déconnexion puis connexion depuis un autre navigateur | [x] | 2026-12-15 | ETU à renseigner |

**Organisation retenue pour les textes traduits (fichiers de langue, tableau, autre) et justification :**

Les préférences sont enregistrées dans une table SQL associée à l’identifiant du compte. Les textes traduits sont regroupés dans `Translations.php` afin de garder les libellés d’interface séparés des vues et de faciliter l’ajout d’autres langues.

---

## Étape 4 : Gestion de la perte de connexion

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Message clair lorsqu'une requête échoue faute de réseau | [x] | 2026-12-15 | ETU à renseigner |
| Saisie du formulaire conservée après l'échec | [x] | 2026-12-15 | ETU à renseigner |
| Bouton pour réessayer | [x] | 2026-12-15 | ETU à renseigner |
| Détection de l'état en ligne ou hors ligne | [x] | 2026-12-15 | ETU à renseigner |
| Aucun doublon créé lorsque l'utilisateur réessaie | [x] | 2026-12-15 | ETU à renseigner |

**Méthode du test (par exemple coupure du réseau dans les outils du navigateur) et résultat :**

Test de coupure réseau dans les outils du navigateur : reste à faire. Le résultat en conditions réelles n'est donc pas encore constaté.

**Explication en 3 lignes : pourquoi un nouvel essai peut créer un doublon et comment l'éviter :**

Si le serveur traite la commande mais que sa réponse n'atteint pas le navigateur, un nouvel envoi peut normalement créer une seconde commande.
Ici, le panier est vidé côté serveur après la création réussie.
Un nouvel essai avec le même panier ne peut donc pas recréer cette commande.

---

## Étape 5 : Contrôle qualité final

- [x] Aucun secret (mot de passe, clé, identifiant de messagerie) dans le dépôt Git
- [x] Droits vérifiés sur chaque route, y compris les nouvelles (corbeille, journal, préférences)
- [x] Base SQLite recréée de zéro à partir des scripts, sans erreur
- [ ] Parcours principaux relus par le binôme sur téléphone et sur ordinateur
- [x] Liste des fonctions non terminées, avec leur état, rédigée dans le `README`
- [ ] (Optionnel) Tests automatisés sur les parcours critiques

**Faiblesses connues du projet, expliquées honnêtement :** L’envoi réel d’e-mails et le système de notifications ne sont pas configurés. La traduction anglaise est partielle. Parcours mobile non teste

---

## Étape 6 : Jalon final du niveau 3 et démonstration

- [x] Dépôt Git propre, avec un historique de commits lisible
- [ ] `README` à jour (installation, lancement, comptes de démonstration)
- [ ] `schema.sql` et `seed.sql` à jour
- [ ] Note de recherche complète, sources incluses

**Scénario de démonstration du niveau 3 réalisé sans erreur :**

- [ ] Demander la réinitialisation d'un mot de passe et suivre le lien reçu
- [ ] Vérifier une adresse e-mail à l'inscription
- [ ] Changer le statut d'une commande et consulter son historique
- [ ] Supprimer un élément, le retrouver dans la corbeille, puis le restaurer
- [ ] Montrer une alerte de stock bas et suivre son lien vers la liste filtrée
- [ ] Changer la langue et vérifier qu'elle est conservée après reconnexion
- [ ] Consulter le journal en tant qu'administrateur et y retrouver les actions précédentes
- [ ] Simuler une perte de connexion pendant un envoi de formulaire

**Adresse du dernier commit : …**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| etape 2  | codex | perfectionnement de la requete sql  | dans le terminal | integration aux code |
| etape 3      | codex              | mis en place de la deuxieme langue                        | interface                       | aucun                                    |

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

## Répartition du travail pour la partie 2

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | … |
| Membre 2 (ETU 2) | … |

---

## Bilan final du projet

**Points réussis :** …

**Difficultés principales du projet :** …

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** …

**Évolution de la façon de travailler avec l'IA entre le niveau 1 et le niveau 3 :** …

**Points à reprendre avec l'enseignant :** …

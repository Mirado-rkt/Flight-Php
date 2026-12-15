# Suivi d'avancement du binôme : niveau 3, partie 1 (sécurité du compte et traçabilité)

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

## Prérequis : niveau 2 validé

- [ ] Produits, commandes et lignes de commande fonctionnent, avec le total recalculé
- [ ] Tri, recherche et filtres fonctionnent côté serveur
- [ ] La suppression logique (`deleted_at`) fonctionne
- [ ] Le tableau de bord, le profil et les retours à l'utilisateur sont en place
- [ ] Le `README` et les scripts `schema.sql` et `seed.sql` sont à jour

**Points du niveau 2 encore fragiles à corriger avant de continuer :** …

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Mot de passe oublié | À faire | … |
| 2 | Vérification de l'adresse e-mail | À faire | … |
| 3 | Journal des actions sensibles | À faire | … |
| 4 | Historique des changements de statut des commandes | À faire | … |
| 5 | Tests de sécurité de la partie 1 | À faire | … |
| 6 | Jalon de la partie 1 | À faire | … |

---

## Étape 1 : Mot de passe oublié

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Page de demande de réinitialisation | [x] | 2026-12-14 | |
| Jeton aléatoire stocké avec une date d'expiration | [x] | 2026-12-14 |  |
| Lien de réinitialisation envoyé (envoi réel ou simulé) | [x] | 2026-12-14 |  |
| Page de saisie du nouveau mot de passe | [x] | 2026-12-14 |  |
| Jeton à usage unique, invalidé après emploi | [x] | 2026-12-14 |  |
| Message identique que le compte existe ou non | [x] | 2026-12-14 |  |
| Limite du nombre de demandes par adresse ou par période | [x] | 2026-12-14 | |

**Choix à justifier :**

- Durée de validité du jeton et raison de ce choix : 1 heure pour limiter la durée d'utilisation d'un lien intercepté tout en laissant le temps de consulter l'e-mail.
- Jeton stocké en clair ou haché, avec la raison : Haché en SHA-256 en base ; seul le jeton aléatoire brut figure dans le lien.
- Envoi réel d'e-mail ou envoi simulé (fichier de log, outil de test) : Envoi simulé en développement, avec lien affiché après une demande valide ; aucun lien de démonstration en production.

**Explication en 3 lignes : pourquoi le jeton doit expirer et ne servir qu'une fois :**

Le jeton expire après une heure pour réduire le risque lié à un lien intercepté.
Il est stocké sous forme hachée afin qu'une lecture de la base ne révèle pas un lien utilisable.
Après changement du mot de passe, il est supprimé et ne peut donc pas servir une seconde fois.

---

## Étape 2 : Vérification de l'adresse e-mail

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Champ de suivi de la vérification (par exemple `email_verified_at`) | [ ] | … | … |
| Lien de vérification envoyé à l'inscription | [ ] | … | … |
| Renvoi possible du lien | [ ] | … | … |
| Accès limité tant que l'adresse n'est pas vérifiée | [ ] | … | … |
| Changement d'adresse : nouvelle adresse vérifiée avant remplacement | [ ] | … | … |
| Ancienne adresse conservée jusqu'à la confirmation | [ ] | … | … |

**Règle retenue pour l'accès avant vérification (fonctions bloquées ou non) et justification :**

…

---

## Étape 3 : Journal des actions sensibles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table `AuditLog` ajoutée au schéma | [ ] | … | … |
| Connexions échouées enregistrées | [ ] | … | … |
| Suppressions (logiques et définitives) enregistrées | [ ] | … | … |
| Changements de rôle enregistrés | [ ] | … | … |
| Écran `/admin/journal` réservé à l'administrateur | [ ] | … | … |
| Liste paginée avec filtre par action, utilisateur et date | [ ] | … | … |
| Aucune donnée sensible écrite dans le journal (mots de passe, jetons) | [ ] | … | … |

**Liste des actions journalisées et justification de chacune :**

| Action | Raison de la journaliser |
|---|---|
| … | … |

---

## Étape 4 : Historique des changements de statut des commandes

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table d'historique (commande, ancien statut, nouveau statut, utilisateur, date) | [x] | 2026-12-15 | ETU à renseigner |
| Enregistrement automatique à chaque changement de statut | [x] | 2026-12-15 | ETU à renseigner |
| Affichage chronologique dans le détail d'une commande | [x] | 2026-12-15 | ETU à renseigner |
| Transitions de statut autorisées définies et contrôlées côté serveur | [x] | 2026-12-15 | ETU à renseigner |

**Transitions autorisées (à compléter) :**

| Statut de départ | Statuts possibles ensuite | Rôle autorisé |
|---|---|---|
| envoyée | traitée ou annulée | Gestionnaire ou administrateur |
| traitée | annulée | Gestionnaire ou administrateur |
| annulée | Aucune transition autorisée | Aucune |

---

## Étape 5 : Tests de sécurité de la partie 1

| Test | Résultat attendu | Résultat constaté |
|---|---|---|
| Jeton de réinitialisation expiré | Refusé avec un message clair | Non teste |
| Jeton de réinitialisation déjà utilisé | Refusé | Non teste |
| Demande de réinitialisation pour une adresse inconnue | Même message que pour une adresse connue | Non teste |
| Plusieurs demandes rapprochées | Limite appliquée | Non teste |
| Accès au journal avec un compte non administrateur | Refus (403) | refus 403|
| Changement de statut non autorisé par un utilisateur | Refus | erreur 403 |

**Autres tests réalisés :** …

---

## Étape 6 : Jalon de la partie 1

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [ ] `README` à jour (installation, lancement, comptes de démonstration, méthode d'envoi des e-mails)
- [ ] `schema.sql` et `seed.sql` à jour
- [ ] Les trois fonctions (mot de passe oublié, vérification de l'e-mail, journal) présentables en démonstration

**Adresse du dernier commit : …**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| … | … | … | … | … |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

…

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| … | … | … | … | … |

---

## Répartition du travail pour la partie 1

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | … |
| Membre 2 (ETU 2) | … |

---

## Bilan de la partie 1

**Points réussis :** …

**Difficultés principales :** …

**Notion de sécurité mieux comprise après cette partie, expliquée avec les mots du binôme :** …

**Points à reprendre avec l'enseignant :** …

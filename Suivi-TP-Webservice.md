# Suivi — TP Webservices REST avec versions

**Binôme** : ………………………………………………
**Classe / promotion** : ………………………………………………
**Dépôt Git** : ………………………………………………

> Remplissez ce fichier au fil du TP, après chaque partie. Il sera récupéré en fin de séance.
> Statuts possibles : `À faire` · `En cours` · `Fait` · `Bloqué`

---

## 1. Avancement

| Partie | Intitulé | Statut | Temps passé (min) | Commit (hash court) |
|--------|----------|--------|-------------------|---------------------|
| 0 | Préparation | Fait | | |
| 1 | Isoler le modèle | Fait | | |
| 2 | Première route API v1 | Fait | | |
| 3 | Codes HTTP et erreurs JSON | Fait | | |
| 4 | POST, PUT, DELETE | Fait | | |
| 5 | Validation et format d'erreur v1 | À faire | | |
| 6 | Pourquoi versionner (exercice) | À faire | | |
| 7 | Version 2 | À faire | | |
| 8 | Dépréciation de la v1 | À faire | | |
| 9 | Documentation | À faire | | |
| 10 | Facultatif | À faire | | |

---


## 2. Preuves de fonctionnement

Collez, pour chaque partie terminée, la commande `curl` utilisée et les premières lignes de la réponse (code de statut compris).

### Partie 1 — Isoler le modèle

Vérification : aucune requête SQL ni appel PDO (`query`/`prepare`) dans `app/routes` et `app/views`. Les opérations de commandes utilisent déjà `OrderModel`, `OrderLineModel` et les méthodes CRUD de `BaseModel`. La partie 1 est donc satisfaite sans créer un modèle `CommandeModel` en doublon. Recherche effectuée avec `rg` dans les routes et les vues.

### Partie 2 — `GET /api/v1/commandes`

```
curl.exe -i http://localhost:8000/api/v1/commandes
HTTP/1.1 200 OK
Date: Tue, 15 Dec 2026 08:24:14 GMT
Connection: close
Content-Type: application/json

[{"id":3,"client":"Aina Rakoto","montant":22000,"statut":"envoyee","date_cmd":"2026-12-08"},{"id":2,"client":"Koto Jean","montant":45000,"statut":"traitee","date_cmd":"2026-12-04"},{"id":1,"client":"Aina Rakoto","montant":70000,"statut":"traitee","date_cmd":"2026-12-02"}]

curl -i http://localhost:8000/api/v1/commandes/999999
HTTP/1.1 404 Not Found
{"erreur":"Commande introuvable."}

```

### Partie 3 — 404 JSON

```
curl.exe -i http://localhost:8000/api/v1/commandes/9999
HTTP/1.1 404 Not Found
Content-Type: application/json
{"erreur":"Commande introuvable."}

curl.exe -i http://localhost:8000/api/v1/inconnu
HTTP/1.1 404 Not Found
Content-Type: application/json
{"erreur":"Route introuvable"}

Contrôle de non-régression : une URL web inexistante conserve la réponse 404 HTML.
```

### Partie 4 � POST / PUT / DELETE

```
curl -i -X POST http://localhost:8000/api/v1/commandes -H "Content-Type: application/json" -d '{"client":"Rakoto","montant":15000,"statut":"en_attente","date_cmd":"2026-12-15"}'
HTTP/1.1 201 Created
Location: /api/v1/commandes/4
Content-Type: application/json
{"id":4,"client":"Rakoto","montant":15000,"statut":"en_attente","date_cmd":"2026-12-15"}

curl -i -X PUT http://localhost:8000/api/v1/commandes/4 -H "Content-Type: application/json" -d '{"client":"Rakoto","montant":18000,"statut":"payee","date_cmd":"2026-12-15"}'
HTTP/1.1 200 OK
Host: localhost:8000
Date: Tue, 15 Dec 2026 10:40:27 GMT
Pragma: no-cache
Content-Type: application/json
{"id":4,"client":"Rakoto","montant":18000,"statut":"payee","date_cmd":"2026-12-15"}

curl -i -X DELETE http://localhost:8000/api/v1/commandes/4
HTTP/1.1 204 No Content
Host: localhost:8000
Date: Tue, 15 Dec 2026 10:41:19 GMT
```
### Partie 5 — Validation (400)

```
(commande + réponse)
```

### Partie 7 — Liste v2 avec pagination et filtre

```
(commande + réponse)
```

### Partie 8 — En-têtes de dépréciation sur la v1

```
(commande + en-têtes reçus)
```

---

## 3. Exercice de la partie 6 : classement des changements

| # | Changement | Compatible ou cassant | Justification (1 phrase) |
|---|------------|-----------------------|--------------------------|
| 1 | Ajouter le champ `email` | | |
| 2 | Renommer `date_cmd` en `date_commande` | | |
| 3 | Passer `montant` à un objet `{valeur, devise}` | | |
| 4 | Ajouter le paramètre facultatif `?statut=` | | |
| 5 | Entourer la liste d'un objet `{ "data": [...] }` | | |
| 6 | Renvoyer 404 au lieu d'une liste vide | | |

---

## 4. Questions de réflexion

**Partie 2 — Que renvoie l'API quand la table est vide ? Est-ce du JSON valide ?**

…

**Partie 7 — Pourquoi n'est-il pas nécessaire de dupliquer le SQL entre la v1 et la v2 ?**

…

**Partie 7 — Où modifier le code si une nouvelle règle de validation apparaît ? Combien de fichiers sont concernés ?**

…

**Partie 7 — Quel changement du cahier aurait pu être ajouté à la v1 sans la casser ? Pourquoi ne l'a-t-on pas fait ?**

…

---

## 5. Test de non-régression de la v1

| Appel testé | Réponse identique avant/après la v2 ? (oui/non) | Si non, correction apportée |
|-------------|-----------------------------------------------|-----------------------------|
| Liste | | |
| Un élément | | |
| Élément inexistant (404) | | |
| Création | | |
| Validation (400) | | |
| Suppression | | |

---

## 6. Difficultés rencontrées

| Partie | Difficulté | Solution trouvée (ou question restée ouverte) |
|--------|------------|-----------------------------------------------|
| | | |
| | | |
| | | |

---

## 7. Usage de l'IA

L'IA est autorisée. Notez chaque usage significatif.

| Partie | Outil utilisé | Demande formulée (résumé) | Réponse utilisée telle quelle, adaptée ou rejetée ? | Vérification faite (test, lecture, curl) |
|--------|---------------|---------------------------|------------------------------------------------------|-------------------------------------------|
| | | | | |
| | | | | |
| | | | | |

Question : citez une proposition de l'IA que vous avez dû corriger, et expliquez l'erreur.

…

---

## 8. Répartition du travail dans le binôme

| Membre | Parties principalement réalisées | Parties relues ou testées pour l'autre |
|--------|----------------------------------|----------------------------------------|
| | | |
| | | |

---

## 9. Bilan

**Trois notions retenues :**

1. …
2. …
3. …

**Une chose à améliorer dans votre API si vous aviez deux heures de plus :**

…



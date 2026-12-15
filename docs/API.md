# API REST Miaro — passages (orders)

Base : `http://localhost:8000`. Format : JSON. Deux versions coexistent : **v1 (dépréciée)** et **v2 (stable)**.

## 1. Routes

| Verbe | Route (v1 et v2) | Description | Succès | Échecs |
|---|---|---|---|---|
| GET | `/api/vN/orders` | Liste des passages | 200 | 400 (v2 : `?status=` invalide) |
| GET | `/api/vN/orders/{id}` | Un passage | 200 | 404 |
| POST | `/api/vN/orders` | Créer un passage | 201 + `Location` | 400 |
| PUT | `/api/vN/orders/{id}` | Modifier un passage | 200 | 400, 404 |
| DELETE | `/api/vN/orders/{id}` | Supprimer un passage | 204 (sans corps) | 404 |

Une URL inconnue (`/api/v9/orders`, `/api/v1/inconnu`) renvoie `404` en JSON : `{"erreur":"Route introuvable"}`.

Corps envoyé pour `POST` (JSON, `Content-Type: application/json`) :
`customer_id`, `created_by`, `visit_date` (`AAAA-MM-JJ`, pas dans le futur) et `lines` (`product_id`, `quantity`). Pour `PUT` : les mêmes champs sans `created_by`, avec `id` de ligne facultatif pour conserver une ligne existante, et `status` facultatif (`open` → `done` → `paid`, ou `cancelled`). En v2, la date peut s'écrire `date_visite`.

## 2. Exemples v1

**Liste**

```bash
curl -i http://localhost:8000/api/v1/orders
```
```
HTTP/1.1 200 OK
Content-Type: application/json
Deprecation: true
Sunset: Wed, 30 Jun 2027 23:59:59 GMT
Link: </api/v2>; rel="successor-version"

[{"id":20,"customer_id":24,"created_by":2,"visit_date":"2026-12-11","status":"open","created_at":"2026-12-11 09:03:01","updated_at":"2026-12-11 09:03:01","customer_name":"Razafindrabe Mirana","created_by_name":"Fanja Rakotomalala","total":40000}, ...]
```

**Un passage**

```bash
curl -i http://localhost:8000/api/v1/orders/21
```
```
HTTP/1.1 200 OK
Content-Type: application/json

{"id":21,"customer_id":1,"created_by":1,"visit_date":"2026-12-15","status":"open","created_at":"2026-12-15 09:04:25","updated_at":"2026-12-15 09:04:25","customer_name":"Rakoto Jean","created_by_name":"Dr Hery Rasoanaivo","total":40000}
```

**Passage inexistant**

```bash
curl -i http://localhost:8000/api/v1/orders/99999
```
```
HTTP/1.1 404 Not Found
Content-Type: application/json

{"erreur":"Passage introuvable"}
```

**Création**

```bash
curl -i -X POST http://localhost:8000/api/v1/orders \
  -H "Content-Type: application/json" \
  -d '{"customer_id": 1, "created_by": 1, "visit_date": "2026-12-15", "lines": [{"product_id": 1, "quantity": 2}]}'
```
```
HTTP/1.1 201 Created
Location: /api/v1/orders/21
Content-Type: application/json

{"id":21,"customer_id":1,"created_by":1,"visit_date":"2026-12-15","status":"open", ... ,"total":40000}
```

**Modification**

```bash
curl -i -X PUT http://localhost:8000/api/v1/orders/21 \
  -H "Content-Type: application/json" \
  -d '{"customer_id": 1, "visit_date": "2026-12-15", "status": "done", "lines": [{"product_id": 4, "quantity": 2}]}'
```
```
HTTP/1.1 200 OK
Content-Type: application/json

{"id":21,"customer_id":1,"created_by":1,"visit_date":"2026-12-15","status":"done", ... ,"total":50000}
```

**Suppression**

```bash
curl -i -X DELETE http://localhost:8000/api/v1/orders/21
```
```
HTTP/1.1 204 No Content
```

**Validation (400)**

```bash
curl -i -X POST http://localhost:8000/api/v1/orders \
  -H "Content-Type: application/json" \
  -d '{"customer_id": 1, "created_by": 999, "visit_date": "2026-12-15", "lines": [{"product_id": 1, "quantity": 2}]}'
```
```
HTTP/1.1 400 Bad Request
Content-Type: application/json

{"erreur":"created_by : Choisissez un utilisateur valide."}
```

## 3. Exemples v2

> À vérifier avec `curl` une fois la v2 en place.

**Liste paginée et filtrée**

```bash
curl -i "http://localhost:8000/api/v2/orders?page=1&limite=5&status=paid"
```
```
HTTP/1.1 200 OK
Content-Type: application/json

{"data":[{"id":1,"customer_id":1,"customer_name":"Rakoto Jean","created_by":2,"montant":{"valeur":55000,"devise":"MGA"},"status":"paid","date_visite":"2026-10-24"}, ...],"meta":{"page":1,"limite":5,"total":12}}
```

**Validation (400)**

```bash
curl -i -X POST http://localhost:8000/api/v2/orders \
  -H "Content-Type: application/json" \
  -d '{"customer_id": 1, "created_by": 999, "date_visite": "2026-12-15", "lines": [{"product_id": 1, "quantity": 2}]}'
```
```
HTTP/1.1 400 Bad Request

{"erreur":{"code":"VALIDATION","message":"Données invalides.","champs":{"created_by":"Choisissez un utilisateur valide."}}}
```

## 4. Différences entre v1 et v2

| # | Changement | v1 | v2 |
|---|---|---|---|
| 1 | Enveloppe de la liste | `[ {...}, {...} ]` | `{ "data": [...], "meta": {...} }` |
| 1b | Enveloppe d'un passage | `{...}` | `{ "data": {...} }` |
| 2 | Champ date | `visit_date` | `date_visite` |
| 3 | Montant | `"total": 55000` | `"montant": { "valeur": 55000, "devise": "MGA" }` |
| 4 | Pagination | aucune | `?page=1&limite=10` (limite bornée 1 à 100) + `meta` |
| 5 | Filtre par statut | aucun | `?status=paid` (`open`, `done`, `paid`, `cancelled`) |
| 6 | Format d'erreur | `{ "erreur": "champ : message" }` | `{ "erreur": { "code", "message", "champs" } }` |

## 5. Calendrier de dépréciation

| Date | Événement |
|---|---|
| 15/12/2026 | La v1 est **dépréciée** : toutes ses réponses portent `Deprecation: true` |
| 30/06/2027 | **Retrait** de la v1 (`Sunset: Wed, 30 Jun 2027 23:59:59 GMT`) |

Chaque réponse v1 contient aussi `Link: </api/v2>; rel="successor-version"`.

## 6. Migrer un client de la v1 vers la v2

1. Remplacez `/api/v1/` par `/api/v2/` dans vos appels.
2. Lisez les listes et les passages dans `data` (et la pagination dans `meta`).
3. Remplacez `visit_date` par `date_visite` et `total` par `montant.valeur`.
4. Lisez les erreurs dans `erreur.code`, `erreur.message` et `erreur.champs`.
5. Pour les listes, ajoutez `?page=` et `?limite=` (10 par défaut), car elles sont paginées.
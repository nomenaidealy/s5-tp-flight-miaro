# Suivi — TP Webservices REST avec versions

**Binôme** : ETU003973 / ETU004074
**Classe / promotion** : P18-A
**Dépôt Git** : https://github.com/nomenaidealy/s5-tp-flight-miaro/

> Remplissez ce fichier au fil du TP, après chaque partie. Il sera récupéré en fin de séance.
> Statuts possibles : `À faire` · `En cours` · `Fait` · `Bloqué`

---

## 1. Avancement

| Partie | Intitulé | Statut | Temps passé (min) | Commit (hash court) |
|--------|----------|--------|-------------------|---------------------|
| 0 | Préparation | Fait | 0 | d724fb0 |
| 1 | Isoler le modèle | Fait | 20 | bae8534 |
| 2 | Première route API v1 | Fait | 30 | 12386a9 |
| 3 | Codes HTTP et erreurs JSON | Fait | 30 | bf9cc8a |
| 4 | POST, PUT, DELETE | Fait | 25 | 3f0dc91|
| 5 | Validation et format d'erreur v1 | Fait | 15 | bae8534 |
| 6 | Pourquoi versionner (exercice) | Fait | 15 |  |
| 7 | Version 2 | Fait | 45 | 198631d |
| 8 | Dépréciation de la v1 | Fait | 10  | 1c5d6b8|
| 9 | Documentation | Fait | 10 | 9352230 |
| 10 | Facultatif | À faire | | |

---

## 2. Preuves de fonctionnement

Collez, pour chaque partie terminée, la commande `curl` utilisée et les premières lignes de la réponse (code de statut compris).

### Partie 2 — `GET /api/v1/commandes`

```bash
nathan@nathan-victus-16:~$ curl -i http://localhost:8000/api/v1/orders
HTTP/1.1 200 OK
Host: localhost:8000
Date: Tue, 15 Dec 2026 08:15:16 GMT
Connection: close
X-Powered-By: PHP/8.5.4
Set-Cookie: PHPSESSID=d0730e070c905c4d671b34278878d845; path=/; HttpOnly
Expires: Thu, 19 Nov 1981 08:52:00 GMT
Cache-Control: no-store, no-cache, must-revalidate
Pragma: no-cache
Content-Type: application/json

[{"id":20,"customer_id":24,"created_by":2,"visit_date":"2026-12-11","status":"open","created_at":"2026-12-11 09:03:01","updated_at":"2026-12-11 09:03:01","customer_name":"Razafindrabe Mirana","created_by_name":"Fanja Rakotomalala","total":40000}, ...]
```

### Partie 3 — 404 JSON

```bash
nathan@nathan-victus-16:~$ curl -i http://localhost:8000/api/v1/orders/99999
HTTP/1.1 404 Not Found
Host: localhost:8000
Date: Tue, 15 Dec 2026 08:16:26 GMT
Connection: close
X-Powered-By: PHP/8.5.4
Set-Cookie: PHPSESSID=180ead0b87b45319dc7d9c2687b89d50; path=/; HttpOnly
Expires: Thu, 19 Nov 1981 08:52:00 GMT
Cache-Control: no-store, no-cache, must-revalidate
Pragma: no-cache
Content-Type: application/json

{"erreur":"Passage introuvable"}
```

```bash
nathan@nathan-victus-16:~$ curl -i http://localhost:8000/api/v1/inconnu 
HTTP/1.1 404 Not Found
Host: localhost:8000
Date: Tue, 15 Dec 2026 08:20:45 GMT
Connection: close
X-Powered-By: PHP/8.5.4
Set-Cookie: PHPSESSID=6f2f511285f32c317bc3841ca02cc243; path=/; HttpOnly
Expires: Thu, 19 Nov 1981 08:52:00 GMT
Cache-Control: no-store, no-cache, must-revalidate
Pragma: no-cache
Content-Type: application/json

{"erreur":"Route introuvable"}
```


### Partie 4 — POST / PUT / DELETE

**POST : créer un passage**

```bash
curl -i -X POST http://localhost:8000/api/v1/orders \
  -H "Content-Type: application/json" \
  -d '{"customer_id": 1, "created_by": 1, "visit_date": "2026-12-15", "lines": [{"product_id": 1, "quantity": 2}]}'; echo
```

```
HTTP/1.1 201 Created
Host: localhost:8000
Date: Tue, 15 Dec 2026 09:04:25 GMT
Connection: close
X-Powered-By: PHP/8.3.6
Location: /api/v1/orders/21
Content-Type: application/json

{"id":21,"customer_id":1,"created_by":1,"visit_date":"2026-12-15","status":"open","created_at":"2026-12-15 09:04:25","updated_at":"2026-12-15 09:04:25","customer_name":"Rakoto Jean","created_by_name":"Dr Hery Rasoanaivo","total":40000}
```

**PUT : modifier le passage et le valider**

```bash
curl -i -X PUT http://localhost:8000/api/v1/orders/21 \
  -H "Content-Type: application/json" \
  -d '{"customer_id": 1, "visit_date": "2026-12-15", "status": "done", "lines": [{"product_id": 4, "quantity": 2}]}'; echo
```

```
HTTP/1.1 200 OK
Host: localhost:8000
Date: Tue, 15 Dec 2026 09:08:54 GMT
Connection: close
X-Powered-By: PHP/8.3.6
Set-Cookie: tracy-session=aca2ed2cfc; expires=Wed, 15 Dec 2027 15:08:54 GMT; Max-Age=31557600; path=/; HttpOnly; SameSite=Lax
Set-Cookie: PHPSESSID=b3a0803e394a26d83e689a3fac4be9fc; path=/; HttpOnly
Expires: Thu, 19 Nov 1981 08:52:00 GMT
Cache-Control: no-store, no-cache, must-revalidate
Pragma: no-cache
Content-Type: application/json

{"id":21,"customer_id":1,"created_by":1,"visit_date":"2026-12-15","status":"done","created_at":"2026-12-15 09:04:25","updated_at":"2026-12-15 09:08:54","customer_name":"Rakoto Jean","created_by_name":"Dr Hery Rasoanaivo","total":50000}
```

**DELETE : supprimer le passage**

```bash
curl -i -X DELETE http://localhost:8000/api/v1/orders/21; echo
```

```
HTTP/1.1 204 No Content
Host: localhost:8000
Date: Tue, 15 Dec 2026 09:10:19 GMT
Connection: close
X-Powered-By: PHP/8.3.6
Set-Cookie: tracy-session=f65534ab34; expires=Wed, 15 Dec 2027 15:10:19 GMT; Max-Age=31557600; path=/; HttpOnly; SameSite=Lax
Set-Cookie: PHPSESSID=a916554ef31b78affcc38bf11c034634; path=/; HttpOnly
Expires: Thu, 19 Nov 1981 08:52:00 GMT
Cache-Control: no-store, no-cache, must-revalidate
Pragma: no-cache
Content-type: text/html; charset=UTF-8
```

### Partie 5 — Validation (400)

```bash
nathan@nathan-victus-16:~$ curl -i -X POST http://localhost:8000/api/v1/orders \
  -H "Content-Type: application/json" \
  -d '{"customer_id":1,"created_by":9999,"visit_date":"2026-12-15","lines":[{"product_id":1,"quantity":1}]}'
HTTP/1.1 400 Bad Request
Host: localhost:8000
Date: Tue, 15 Dec 2026 09:23:36 GMT
Connection: close
X-Powered-By: PHP/8.5.4
Set-Cookie: PHPSESSID=04888ff5823a5e76cadefc3bb75bc5cc; path=/; HttpOnly
Expires: Thu, 19 Nov 1981 08:52:00 GMT
Cache-Control: no-store, no-cache, must-revalidate
Pragma: no-cache
Content-Type: application/json

{"erreur":"created_by : Choisissez un utilisateur valide."}
```

### Partie 7 — Liste v2 avec pagination et filtre

```bash
nathan@nathan-victus-16:~$ curl -i "http://localhost:8000/api/v2/orders?page=1&limite=5&status=paid"
HTTP/1.1 200 OK
Host: localhost:8000
Date: Tue, 15 Dec 2026 09:07:32 GMT
Connection: close
X-Powered-By: PHP/8.5.4
Set-Cookie: PHPSESSID=64dba1b7f9c3b45ad11bc11680acac46; path=/; HttpOnly
Expires: Thu, 19 Nov 1981 08:52:00 GMT
Cache-Control: no-store, no-cache, must-revalidate
Pragma: no-cache
Content-Type: application/json

{"data":[{"id":17,"customer_id":13,"customer_name":"Randriamanana Ony","created_by":2,"montant":{"valeur":25000,"devise":"MGA"},"status":"paid","date_visite":"2026-12-06"},{"id":14,"customer_id":11,"customer_name":"Rakotoarisoa Lova","created_by":2,"montant":{"valeur":60000,"devise":"MGA"},"status":"paid","date_visite":"2026-12-01"},{"id":12,"customer_id":9,"customer_name":"Ravelo Mialy","created_by":1,"montant":{"valeur":20000,"devise":"MGA"},"status":"paid","date_visite":"2026-11-27"},{"id":11,"customer_id":20,"customer_name":"Rabearisoa Fanilo","created_by":2,"montant":{"valeur":170000,"devise":"MGA"},"status":"paid","date_visite":"2026-11-24"},{"id":10,"customer_id":16,"customer_name":"Rakotovao Nomena","created_by":2,"montant":{"valeur":35000,"devise":"MGA"},"status":"paid","date_visite":"2026-11-21"}],"meta":{"page":1,"limite":5,"total":13}}
```

### Partie 8 — En-têtes de dépréciation sur la v1

```bash
nathan@nathan-victus-16:~$ curl -i http://localhost:8000/api/v1/orders | head -n 12
  % Total    % Received % Xferd  Average Speed  Time    Time    Time   Current
                                 Dload  Upload  Total   Spent   Left   Speed
  0      0   0      0   0      0      0      0                              0HTTP/1.1 200 OK
Host: localhost:8000
Date: Tue, 15 Dec 2026 09:36:14 GMT
Connection: close
X-Powered-By: PHP/8.5.4
Set-Cookie: PHPSESSID=1699a19a03a882ae609ff5b3c2d117ff; path=/; HttpOnly
Expires: Thu, 19 Nov 1981 08:52:00 GMT
Cache-Control: no-store, no-cache, must-revalidate
Pragma: no-cache
Deprecation: true
Sunset: Wed, 30 Jun 2027 23:59:59 GMT
Link: </api/v2>; rel="successor-version"
100   4796   0   4796   0      0  1.52M      0                              0
curl: Failed writing body

```

---

## 3. Exercice de la partie 6 : classement des changements

| # | Changement | Compatible ou cassant | Justification (1 phrase) |
|---|------------|-----------------------|--------------------------|
| 1 | Ajouter le champ `email` | Compatible | Un client qui utilise la version v1 ignore les nouveaux champs et utilise les champs existants |
| 2 | Renommer `date_cmd` en `date_commande` | Cassant | Le client v1 ne trouve plus le champ `date_cmd` et obtient sûrement une erreur `undefined` |
| 3 | Passer `montant` à un objet `{valeur, devise}` | Cassant | Le client v1 attend un entier pour calculer ou afficher le montant, un objet casserait toute la logique |
| 4 | Ajouter le paramètre facultatif `?statut=` | Compatible | Les appels v1 qui n'envoient pas ce paramètre reçoive toujours la même réponse qu'avant |
| 5 | Entourer la liste d'un objet `{ "data": [...] }` | Cassant | Le client v1 parcours la réponse comme un tableau |
| 6 | Renvoyer 404 au lieu d'une liste vide | Cassant | Le statut 404 est interprété comme une erreur par le client v1 |

---

## 4. Questions de réflexion

**Partie 2 — Que renvoie l'API quand la table est vide ? Est-ce du JSON valide ?**

L'API renvoie un tableau vide avec le code HTTP ok et l'en-tête `Content-Type : application/json`. Donc oui, c'est bien du JSON valide.

**Partie 7 — Pourquoi n'est-il pas nécessaire de dupliquer le SQL entre la v1 et la v2 ?**

Parce que les deux versions manipulent les mêmes données à travers le model OrderModel : all() pour la v1 et search(), déjà utilisé par le web, pour la pagination et le filtre de la v2. Seule la couche de présentation (OrderPresenterV1 vs OrderPresenterV2) et le formatage du contrôleur diffèrent entre les deux versions

**Partie 7 — Où modifier le code si une nouvelle règle de validation apparaît ? Combien de fichiers sont concernés ?**

Dans un seul fichier applicatif : app/Validation/OrderValidator.php (méthode validate()). Comme les pages web (OrderController), l'API v1 (OrderControllerV1) et l'API v2 (OrderControllerV2) utilisent toutes ce même validateur, les mêmes règles s'appliquent partout

**Partie 7 — Quel changement du cahier aurait pu être ajouté à la v1 sans la casser ? Pourquoi ne l'a-t-on pas fait ?**

Le paramètre de filtre facultatif ?status=, car les clients v1 qui ne l'envoient pas reçoivent toujours la même réponse. On ne l'a pas ajouté pour inciter les clients à migrer vers la v2 plutôt que de continuer à maintenir v1.

---

## 5. Test de non-régression de la v1

| Appel testé | Réponse identique avant/après la v2 ? (oui/non) | Si non, correction apportée |
|-------------|-----------------------------------------------|-----------------------------|
| Liste | oui | |
| Un élément | oui | |
| Élément inexistant (404) | oui | |
| Création | oui | |
| Validation (400) | oui | |
| Suppression | oui | |

---

## 6. Difficultés rencontrées

| Partie | Difficulté | Solution trouvée (ou question restée ouverte) |
|--------|------------|-----------------------------------------------|
| 2 | Le sujet mentionne de charger le nouveau fichier de routage dans `index.php` | Charger plutôt les nouvelles routes dans `bootstrap.php` qui lance `$app->start()` |
| | | |
| | | |

---

## 7. Usage de l'IA

L'IA est autorisée. Notez chaque usage significatif.

| PartieL | Outil utilisé | Demande formulée (résumé) | Réponse utilisée telle quelle, adaptée ou rejetée ? | Vérification faite (test, lecture, curl) |
|--------|---------------|---------------------------|------------------------------------------------------|-------------------------------------------|
| 7 | Antigravity (IA) | Implémenter `OrderPresenterV1`, `OrderPresenterV2`, `OrderControllerV2`, `tests/v1.sh` et les tests PHPUnit | Adaptée (suppression des commentaires superflus, branchement sur `OrderModel::supprimer()` et `OrderValidator` 5 paramètres) | `composer test` (178 tests OK), PHPStan niveau 8 (0 erreur) et `curl -i` CRUD v2 |

Question : citez une proposition de l'IA que vous avez dû corriger, et expliquez l'erreur.

…

---

## 8. Répartition du travail dans le binôme

| Membre | Parties principalement réalisées | Parties relues ou testées pour l'autre |
|--------|----------------------------------|----------------------------------------|
| ETU003973 | Parties 2 et 3 (Reponse.php, erreurs 404/500 JSON, lecture v1) ; Partie 7 (OrderPresenterV1, OrderPresenterV2, OrderControllerV2, routes /api/v2, tests/v1.sh) ; Parties 0 et 6 en commun | Relecture et tests curl / PHPUnit des Parties 1 (OrderModel::supprimer()), 4, 5 (validation created_by, correction json_decode), 8 et 9 |
| ETU004074 | artie 1 (OrderModel::supprimer() transactionnel) ; Parties 4 et 5 (POST/PUT/DELETE v1, validation partagée dans OrderValidator) ; Parties 8 et 9 (DeprecationMiddleware, tests/v2.sh, docs/API.md) ; Parties 0 et 6 en commun | Relecture et tests des Parties 2, 3 et 7 |

---

## 9. Bilan

**Trois notions retenues :**

1. Toute nouvelle version d'API devrait utiliser le même modèle et les mêmes règles de validation (`OrderValidator` dans notre cas)
2. Il est toujours nécessaire d'identifier les changements cassants et compatibles à une version lors de la création d'une nouvelle
3. En API REST, il est important de respecter les codes de statut adaptés et de prévenir les clients du retrait d'une version

**Une chose à améliorer dans votre API si vous aviez deux heures de plus :**

Authentification par token pour protéger les routes API POST, PUT et DELETE



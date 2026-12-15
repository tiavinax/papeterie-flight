# API REST des commandes

Base URL locale : `http://localhost:8000`. Les exemples utilisent la ressource `commandes` et le schéma réel de Papeterie Flight.

## Authentification et données de création

Les lectures sont accessibles sans session dans cette version du TP. Les écritures exigent une session PHP d'un compte connecté dont l'adresse e-mail est vérifiée. `POST` est autorisé aux rôles `utilisateur` et `gestionnaire`; `PUT` et `DELETE` au rôle `gestionnaire`.

Pour les exemples d'écriture, remplacez `SESSION` par le cookie `PHPSESSID` d'une session autorisée. Ne publiez pas sa valeur.

Une commande contient un `client_id`, un statut et une date de création. Son montant est calculé à partir de ses lignes et des prix enregistrés au moment de la commande. À la création, le statut doit être `en_cours`; `cree_le` accepte `AAAA-MM-JJ` ou `AAAA-MM-JJ HH:MM:SS`. La suppression logique annule une commande en cours, rétablit le stock et conserve l'historique.

## Version 1

La v1 renvoie les données brutes du modèle. Les erreurs ont le format `{ "erreur": "message" }`.

| Verbe | Route | Description | Réponses principales |
|---|---|---|---|
| GET | `/api/v1/commandes` | Liste les commandes et leurs lignes | 200 |
| GET | `/api/v1/commandes/{id}` | Lit une commande | 200, 404 |
| POST | `/api/v1/commandes` | Crée une commande et retire le stock | 201, 400, 401, 403, 500 |
| PUT | `/api/v1/commandes/{id}` | Passe une commande en `payee` ou `annulee` | 200, 400, 401, 403, 404, 500 |
| DELETE | `/api/v1/commandes/{id}` | Annule une commande en cours | 204, 400, 401, 403, 404, 500 |

### Lire la liste

```bash
curl -i http://localhost:8000/api/v1/commandes
```

Réponse (extrait) :

```http
HTTP/1.1 200 OK
Content-Type: application/json
```

```json
[{"id":21,"statut":"en_cours","cree_le":"2026-12-15 00:00:00","utilisateur_id":2,"client_id":8,"client":"Collège Saint-Michel","utilisateur":"Voahangy Rasoanaivo","lignes":[{"produit_id":1,"nom":"Cahier A4 96 pages","quantite":1,"prix_unitaire":3500,"total":3500}],"total":3500}]
```

### Lire une commande

```bash
curl -i http://localhost:8000/api/v1/commandes/21
```

Réponse : `200 OK` avec un objet commande au même format qu'un élément de la liste. Pour un identifiant absent, l'API renvoie `404` et `{"erreur":"Commande introuvable"}`.

### Créer une commande

```bash
curl -i -X POST http://localhost:8000/api/v1/commandes \
  -H 'Content-Type: application/json' \
  -b 'PHPSESSID=SESSION' \
  -d '{"client_id":8,"lignes":[{"produit_id":1,"quantite":1}],"statut":"en_cours","cree_le":"2026-12-15"}'
```

Réponse : `201 Created`, un en-tête `Location: /api/v1/commandes/{id}` et la commande créée en JSON.

### Modifier le statut

```bash
curl -i -X PUT http://localhost:8000/api/v1/commandes/21 \
  -H 'Content-Type: application/json' \
  -b 'PHPSESSID=SESSION' \
  -d '{"statut":"payee"}'
```

Réponse : `200 OK` et la commande mise à jour. Une commande annulée remet son stock en vente.

### Annuler une commande

```bash
curl -i -X DELETE http://localhost:8000/api/v1/commandes/22 \
  -b 'PHPSESSID=SESSION'
```

Réponse : `204 No Content`, sans corps. Une commande payée ne peut pas être annulée par cette route.

## Version 2

La v2 enveloppe les données, renomme la date, présente le montant en MGA et ajoute pagination et filtre. Les erreurs ont le format `{ "erreur": { "code": "...", "message": "...", "champs": {...} } }`.

| Verbe | Route | Description | Réponses principales |
|---|---|---|---|
| GET | `/api/v2/commandes?page=1&limite=10&statut=payee` | Liste paginée et filtrée | 200, 400 |
| GET | `/api/v2/commandes/{id}` | Lit une commande v2 | 200, 404 |
| POST | `/api/v2/commandes` | Crée une commande au format v2 | 201, 400, 401, 403, 500 |
| PUT | `/api/v2/commandes/{id}` | Modifie le statut au format v2 | 200, 400, 401, 403, 404, 409, 500 |
| DELETE | `/api/v2/commandes/{id}` | Annule une commande au format v2 | 204, 401, 403, 404, 409, 500 |

### Lire une liste paginée et filtrée

```bash
curl -i 'http://localhost:8000/api/v2/commandes?page=1&limite=5&statut=payee'
```

Réponse (extrait) :

```json
{"data":[{"id":21,"client":"Collège Saint-Michel","montant":{"valeur":3500,"devise":"MGA"},"statut":"payee","date_commande":"2026-12-15"}],"meta":{"page":1,"limite":5,"total":1}}
```

`page` commence à 1. `limite` vaut 10 par défaut et est plafonnée à 100. `statut` accepte `en_cours`, `payee` ou `annulee`.

### Lire une commande

```bash
curl -i http://localhost:8000/api/v2/commandes/21
```

Réponse : `200 OK` avec `{ "data": { ... } }`. Une commande absente renvoie `404` avec une erreur v2 structurée.

### Créer une commande

```bash
curl -i -X POST http://localhost:8000/api/v2/commandes \
  -H 'Content-Type: application/json' \
  -b 'PHPSESSID=SESSION' \
  -d '{"client_id":8,"lignes":[{"produit_id":1,"quantite":1}],"statut":"en_cours","cree_le":"2026-12-15"}'
```

Réponse : `201 Created`, en-tête `Location` et corps `{ "data": { ... } }` au format v2.

### Modifier le statut

```bash
curl -i -X PUT http://localhost:8000/api/v2/commandes/21 \
  -H 'Content-Type: application/json' \
  -b 'PHPSESSID=SESSION' \
  -d '{"statut":"payee"}'
```

Réponse : `200 OK` et `{ "data": { ... } }`. Une erreur de validation contient les détails dans `erreur.champs`.

### Annuler une commande

```bash
curl -i -X DELETE http://localhost:8000/api/v2/commandes/22 \
  -b 'PHPSESSID=SESSION'
```

Réponse : `204 No Content`, sans corps.

## Différences entre versions

| Élément | v1 | v2 |
|---|---|---|
| Enveloppe | Tableau direct | Objet `data` et `meta` |
| Date | `cree_le` avec date et heure | `date_commande` au format `AAAA-MM-JJ` |
| Montant | Nombre entier en Ariary | Objet `{ "valeur": ..., "devise": "MGA" }` |
| Pagination | Aucune | `page` et `limite` |
| Filtre | Aucun | `statut` |
| Erreur | Message simple | Code, message et détails par champ |

## Dépréciation et retrait

Depuis le 15 décembre 2026, les routes v1 envoient `Deprecation: true` et un lien vers la v2. La date de retrait annoncée est le 30 juin 2027 à 23:59:59 GMT (`Sunset: Wed, 30 Jun 2027 23:59:59 GMT`).

## Migration v1 vers v2

1. Remplacer `/api/v1` par `/api/v2`.
2. Lire les commandes dans `data` et la pagination dans `meta`.
3. Renommer `cree_le` en `date_commande` et lire `montant.valeur`/`montant.devise`.
4. Adapter le client au format d'erreur v2.
5. Tester avec le filtre `statut` et les paramètres `page`/`limite`.

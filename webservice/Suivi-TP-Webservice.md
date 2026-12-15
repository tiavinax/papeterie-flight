# Suivi — TP Webservices REST avec versions

**Binôme** :  ETU003955 & ETU004372
**Classe / promotion** : P18A
**Dépôt Git** : https://github.com/tiavinax/papeterie-flight.git

> Remplissez ce fichier au fil du TP, après chaque partie. Il sera récupéré en fin de séance.
> Statuts possibles : `À faire` · `En cours` · `Fait` · `Bloqué`

---

## 1. Avancement

| Partie | Intitulé | Statut | Temps passé (min) | Commit (hash court) |
|--------|----------|--------|-------------------|---------------------|
| 0 | Préparation | Fait | 06 | 962aefe |
| 1 | Isoler le modèle | Fait | 01 | x |
| 2 | Première route API v1 | Fait | 20 | b5ad467 |
| 3 | Codes HTTP et erreurs JSON | Fait | 30 |4478d4e |
| 4 | POST, PUT, DELETE | Fait | 40 | a2171fb |
| 5 | Validation et format d'erreur v1 | Fait | 30 | a751246 |
| 6 | Pourquoi versionner (exercice) | Fait | 25 | 3635b86 |
| 7 | Version 2 | Fait | 30 | 78005b2 |
| 8 | Dépréciation de la v1 | À faire | | |
| 9 | Documentation | À faire | | |
| 10 | Facultatif | À faire | | |

---

## 2. Preuves de fonctionnement

Collez, pour chaque partie terminée, la commande `curl` utilisée et les premières lignes de la réponse (code de statut compris).

### Partie 2 — `GET /api/v1/commandes`

```bash
tiavina-anjaranomena@tiavina-anjaranomena-HP-ProBook-650-G1:~$ curl -i http://localhost:8000/api/v1/commandes
HTTP/1.1 200 OK
Content-Type: application/json (type de donnee json)
Content-Length: 7079

[{"id":20,"statut":"annulee","cree_le":"2026-12-08 09:08:12","utilisateur_id":6,"client_id":8,"client":"Coll\u00e8ge Saint-Michel","utilisateur":"TIAVINA","lignes":[{"produit_id":7,"nom":"Cahier 200 pages","quantite":2,"prix_unitaire":8000,"total":16000},{"produit_id":1,"nom":"Cahier A4 96 pages","quantite":1,"prix_unitaire":3500,"total":3500}]}]

(corps tronqué pour la lisibilité)
```
### Partie 3 — 404 JSON

```bash
curl -i http://localhost:8000/api/v1/commandes/99999

HTTP/1.1 404 Not Found
Host: localhost:8000
Date: Tue, 15 Dec 2026 07:54:41 GMT
Connection: close
X-Powered-By: PHP/8.3.6
Set-Cookie: PHPSESSID=<masqué>; path=/
Expires: Thu, 19 Nov 1981 08:52:00 GMT
Cache-Control: no-store, no-cache, must-revalidate
Pragma: no-cache
Content-Type: application/json
Content-Length: 33

{"erreur":"Commande introuvable"}

curl -i http://localhost:8000/api/v1/inconnu 

HTTP/1.1 404 Not Found
Host: localhost:8000
Date: Tue, 15 Dec 2026 07:56:06 GMT
Connection: close
X-Powered-By: PHP/8.3.6
Set-Cookie: PHPSESSID=<masqué>; path=/
Expires: Thu, 19 Nov 1981 08:52:00 GMT
Cache-Control: no-store, no-cache, must-revalidate
Pragma: no-cache
Content-Type: application/json
Content-Length: 30

{"erreur":"Route introuvable"}
```

### Partie 4 — POST / PUT / DELETE

```
(commandes + codes de statut obtenus)
```
**Creation de commande**
```bash
curl -i -X POST http://localhost:8000/api/v1/commandes \
  -H 'Content-Type: application/json' \
  -b 'PHPSESSID=<cookie de session masqué>' \
  -d '{"client_id":8,"lignes":[{"produit_id":1,"quantite":1}],"statut":"en_cours","cree_le":"2026-12-15"}'

  HTTP/1.1 201 Created
Host: localhost:8000
Date: Tue, 15 Dec 2026 08:16:52 GMT
Connection: close
X-Powered-By: PHP/8.3.6
Expires: Thu, 19 Nov 1981 08:52:00 GMT
Cache-Control: no-store, no-cache, must-revalidate
Pragma: no-cache
Location: /api/v1/commandes/21
Content-Type: application/json
Content-Length: 282

{"id":21,"statut":"en_cours","cree_le":"2026-12-15 00:00:00","utilisateur_id":2,"client_id":8,"client":"Coll\u00e8ge Saint-Michel","utilisateur":"Voahangy Rasoanaivo","lignes":[{"produit_id":1,"nom":"Cahier A4 96 pages","quantite":1,"prix_unitaire":3500,"total":3500}],"total":3500}
```

**Mise à jour du statut** 

```bash
curl -i -X PUT http://localhost:8000/api/v1/commandes/21 \
  -H 'Content-Type: application/json' \
  -b 'PHPSESSID=3jh1o4217ik79iv8iheoq2hpqv' \
  -d '{"statut":"payee"}'

HTTP/1.1 200 OK
Host: localhost:8000
Date: Tue, 15 Dec 2026 08:24:28 GMT
Connection: close
X-Powered-By: PHP/8.3.6
Expires: Thu, 19 Nov 1981 08:52:00 GMT
Cache-Control: no-store, no-cache, must-revalidate
Pragma: no-cache
Content-Type: application/json
Content-Length: 279

{"id":21,"statut":"payee","cree_le":"2026-12-15 00:00:00","utilisateur_id":2,"client_id":8,"client":"Coll\u00e8ge Saint-Michel","utilisateur":"Voahangy Rasoanaivo","lignes":[{"produit_id":1,"nom":"Cahier A4 96 pages","quantite":1,"prix_unitaire":3500,"total":3500}],"total":3500}
```

**Suppression logique (annulation)** 

```bash
curl -i -X DELETE http://localhost:8000/api/v1/commandes/9 \
  -b 'PHPSESSID=3jh1o4217ik79iv8iheoq2hpqv'

HTTP/1.1 204 No Content
Host: localhost:8000
Date: Tue, 15 Dec 2026 08:25:56 GMT
Connection: close
X-Powered-By: PHP/8.3.6
Expires: Thu, 19 Nov 1981 08:52:00 GMT
Cache-Control: no-store, no-cache, must-revalidate
Pragma: no-cache
Content-type: text/html; charset=UTF-8

```

Le status du commande devient annulée, le stock est restauré et l'historique est conservé.

### Partie 5 — Validation (400)

```bash
curl -i -X POST http://localhost:8000/api/v1/commandes \
  -H 'Content-Type: application/json' \
  -b 'PHPSESSID=3jh1o4217ik79iv8iheoq2hpqv' \
  -d '{"client_id":0,"lignes":[{"produit_id":1,"quantite":1}],"statut":"en_cours","cree_le":"2026-12-15"}'

HTTP/1.1 400 Bad Request
Host: localhost:8000
Date: Tue, 15 Dec 2026 08:37:34 GMT
Connection: close
X-Powered-By: PHP/8.3.6
Expires: Thu, 19 Nov 1981 08:52:00 GMT
Cache-Control: no-store, no-cache, must-revalidate
Pragma: no-cache
Content-Type: application/json
Content-Length: 59

{"erreur":"client_id : identifiant entier positif attendu"}
```

### Partie 6 — Pourquoi versionner ?

Le versionnement permet de faire évoluer l’API tout en laissant aux clients existants le temps de migrer. Les changements compatibles peuvent être ajoutés à la version actuelle ; les changements cassants doivent être proposés dans une nouvelle version.

| # | Changement | Compatible ou cassant | Justification |
|---|---|---|---|
| 1 | Ajouter le champ `email` | Compatible | Un client existant peut continuer à lire les champs qu’il connaît et ignorer ce champ ajouté. |
| 2 | Renommer `date_cmd` en `date_commande` | Cassant | Les clients qui lisent `date_cmd` ne trouveront plus ce champ. |
| 3 | Remplacer `montant: 15000` par `montant: {"valeur":15000,"devise":"MGA"}` | Cassant | Le type et la structure de `montant` changent ; les clients qui attendent un nombre ne pourront plus le traiter comme avant. |
| 4 | Ajouter le paramètre facultatif `?statut=payee` | Compatible | Les anciens appels sans ce paramètre gardent leur comportement. |
| 5 | Envelopper la liste dans `{ "data": [...] }` | Cassant | Les clients qui attendent directement un tableau recevront désormais un objet. |
| 6 | Renvoyer `404` au lieu de `200` avec une liste vide | Cassant | Les clients perdent le code de succès qu’ils attendaient et peuvent traiter différemment l’absence de résultats. |

### Partie 7 — Liste v2 avec pagination et filtre

```bash
curl -i "http://localhost:8000/api/v2/commandes?page=1&limite=5&statut=payee"

HTTP/1.1 200 OK
Host: localhost:8000
Date: Tue, 15 Dec 2026 08:58:43 GMT
Connection: close
X-Powered-By: PHP/8.3.6
Set-Cookie: PHPSESSID=vhav31vhjm2g7phl0ilfgs8cfl; path=/
Expires: Thu, 19 Nov 1981 08:52:00 GMT
Cache-Control: no-store, no-cache, must-revalidate
Pragma: no-cache
Content-Type: application/json
Content-Length: 696

{"data":[{"id":21,"client":"Coll\u00e8ge Saint-Michel","montant":{"valeur":3500,"devise":"MGA"},"statut":"payee","date_commande":"2026-12-15"},{"id":19,"client":"Coll\u00e8ge Saint-Michel","montant":{"valeur":22700,"devise":"MGA"},"statut":"payee","date_commande":"2026-12-08"},{"id":8,"client":"Imprimerie Fanilo","montant":{"valeur":36000,"devise":"MGA"},"statut":"payee","date_commande":"2026-12-02"},{"id":7,"client":"Librairie Soa","montant":{"valeur":164000,"devise":"MGA"},"statut":"payee","date_commande":"2026-12-01"},{"id":6,"client":"Association lafatra","montant":{"valeur":69000,"devise":"MGA"},"statut":"payee","date_commande":"2026-11-28"}],"meta":{"page":1,"limite":5,"total":13}}

curl -s  http://localhost:8000/api/v1/commandes

[{"id":21,"statut":"payee","cree_le":"2026-12-15 00:00:00","utilisateur_id":2,"client_id":8,"client":"Coll\u00e8ge Saint-Michel","utilisateur":"Voahangy Rasoanaivo","lignes":[{"produit_id":1,"nom":"Cahier A4 96 pages","quantite":1,"prix_unitaire":3500,"total":3500}],"total":3500},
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



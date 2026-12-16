# Suivi — TP Webservices REST avec versions

**Binôme** : ETU004031 ET ETU004273
**Classe / promotion** : P18 B
**Dépôt Git** : https://github.com/Hanaa-slay/Aesthetica

> Remplissez ce fichier au fil du TP, après chaque partie. Il sera récupéré en fin de séance.
> Statuts possibles : `À faire` · `En cours` · `Fait` · `Bloqué`

---

## 1. Avancement

| Partie | Intitulé | Statut | Temps passé (min) | Commit (hash court) |
|--------|----------|--------|-------------------|---------------------|
| 0 | Préparation | À faire | 10 | c0671cc1dac15d419b67ca7f6e882ef2c8daf088 |
| 1 | Isoler le modèle | En cours | 0 | |
| 2 | Première route API v1 | Fait (lecture) | 20  ||
| 3 | Codes HTTP et erreurs JSON | Terminé | 5 | |
| 4 | POST, PUT, DELETE | À faire |Terminé | 20 |
| 5 | Validation et format d'erreur v1 | Terminé | 10 | |
| 6 | Pourquoi versionner (exercice) | À faire | | |
| 7 | Version 2 | À faire | | |
| 8 | Dépréciation de la v1 | À faire | | |
| 9 | Documentation | À faire | | |
| 10 | Facultatif | À faire | | |

---

## 2. Preuves de fonctionnement

Collez, pour chaque partie terminée, la commande `curl` utilisée et les premières lignes de la réponse (code de statut compris).

### Partie 2 — `GET /api/v1/commandes`

```http
GET /api/v1/commandes
Réponse attendue : 200, application/json, tableau de commandes (peut être [] si aucune commande).
```

Route individuelle : `GET /api/v1/commandes/{id}` renvoie la commande en JSON ou `404` avec `{"erreur":"Commande introuvable"}`.

### Partie 3 — 404 JSON

```
curl -i http://localhost:8000/api/v1/commandes/1 : 200 
curl -i http://localhost:8000/api/v1/commandes/99999: 404 "Commande introuvable"
curl -i http://localhost:8000/api/v1/inconnu: 404 "Route introuvable"
```

### Partie 4 — POST / PUT / DELETE

```
curl -i -X POST http://localhost:8000/api/v1/commandes \
  -H "Content-Type: application/json" \
  -d '{"id_utilisateur":1,"adresse_livraison":"Analakely"}'
> 201 : created
curl -i -X PUT http://localhost:8000/api/v1/commandes/5 \
  -H "Content-Type: application/json" \
  -d '{"id_utilisateur":1,"adresse_livraison":"Ivandry"}' 
> 200: OK
curl -i -X DELETE http://localhost:8000/api/v1/commandes/5
> 204: No Content
curl -i http://localhost:8000/api/v1/commandes/5 
> 404: Not found 
```

### Partie 5 — Validation (400)

curl -i -X POST http://localhost:8000/api/v1/commandes \
  -H "Content-Type: application/json" -d '{"id_utilisateur":99999,"adresse_livraison":""}'
  > 400

curl -i -X POST http://localhost:8000/api/v1/commandes \
  -H "Content-Type: application/json" -d '{"id_utilisateur":1}'
> 400

curl -i -X POST http://localhost:8000/api/v1/commandes \
  -H "Content-Type: application/json" -d '{abc'
> 400

curl -s http://localhost:8000/api/v1/commandes/1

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

Un tableau JSON vide [] si aucune commande n'existe. C'est du JSON valide

**Partie 7 — Pourquoi n'est-il pas nécessaire de dupliquer le SQL entre la v1 et la v2 ?**


**Partie 7 — Où modifier le code si une nouvelle règle de validation apparaît ? Combien de fichiers sont concernés ?**


**Partie 7 — Quel changement du cahier aurait pu être ajouté à la v1 sans la casser ? Pourquoi ne l'a-t-on pas fait ?**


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
| 1–2 | Le code de départ pointait vers `vue_commandes`, absente du schéma | Lecture redirigée vers la vue existante `v_commande`; route API enregistrée dans le routeur Flight du projet. |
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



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
| 0 | Préparation | Terminé | 10 | c0671cc1dac15d419b67ca7f6e882ef2c8daf088 |
| 1 | Isoler le modèle | Terminé | 0 | |
| 2 | Première route API v1 | Fait (lecture) | 20  | 102e195564a4a9b7839b4f474ced78c759a8c2a0 |
| 3 | Codes HTTP et erreurs JSON | Terminé | 5 | bf5e80c8ee18c1d34464bdc085417d3a52374307 |
| 4 | POST, PUT, DELETE | Terminé | 20 | 1aff94b373bc2ab8ae4d2088c9f1a4eb6ed61763 |
| 5 | Validation et format d'erreur v1 | Terminé | 10 | b1d78c95953784b3fad13c8e35b457af262161f4 |
| 6 | Pourquoi versionner (exercice) | Terminé | 10 | |
| 7 | Version 2 | Terminé | 50 | 2f278107fab6a4a0f0f693ea5ce65399e8e464ba |
| 8 | Dépréciation de la v1 | Terminé | 5 | a7527bf0ab577a0c5657df61f6226c206fea41d9 |
| 9 | Documentation | Terminé | | |
| 10 | Facultatif | Terminé | | |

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
```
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


(commande + réponse)
```
curl -i "http://localhost:8000/api/v2/commandes?page=1&limite=5&statut=command%C3%A9"
```

```json
{
  "data": [
    {
      "id": 4,
      "client": "Client Test 2",
      "montant": {
        "valeur": 32000,
        "devise": "MGA"
      },
      "statut": "commandé",
      "date_commande": "2026-12-09 16:45:00"
    },
    {
      "id": 5,
      "client": "Michael Olise",
      "montant": {
        "valeur": 60000,
        "devise": "MGA"
      },
      "statut": "commandé",
      "date_commande": "2026-12-16 11:14:44"
    },
    {
      "id": 6,
      "client": "Admin Test",
      "montant": {
        "valeur": 0,
        "devise": "MGA"
      },
      "statut": "commandé",
      "date_commande": "2026-12-17 17:16:40"
    },
    {
      "id": 10,
      "client": "Admin Test",
      "montant": {
        "valeur": 0,
        "devise": "MGA"
      },
      "statut": "commandé",
      "date_commande": "2026-12-17 17:20:40"
    },
    {
      "id": 14,
      "client": "Admin Test",
      "montant": {
        "valeur": 0,
        "devise": "MGA"
      },
      "statut": "commandé",
      "date_commande": "2026-12-17 17:24:40"
    }
  ],
  "meta": {
    "page": 1,
    "limite": 5,
    "total": 27
  }
}
```

### Partie 8 — En-têtes de dépréciation sur la v1


(commande + en-têtes reçus)
```bash
zenoh@zenoh-TUF-GAMING-FX504GE-FX80GE:~/S5/Mr Rojo/GitLabEval/309/Aesthetica$ curl -i http://localhost:8000/api/v1/commandes | head -n 12
  % Total    % Received % Xferd  Average Speed   Time    Time     Time  Current
                                 Dload  Upload   Total   Spent    Left  Speed
  0     0    0     0    0     0      0      0 --:--:-- --:--:-- --:--:--     0HTTP/1.1 200 OK
Host: localhost:8000
Date: Fri, 18 Dec 2026 02:36:11 GMT
Connection: close
X-Powered-By: PHP/8.3.6
Set-Cookie: tracy-session=b6b0689f4f; expires=Sat, 18 Dec 2027 08:36:11 GMT; Max-Age=31557600; path=/; HttpOnly; SameSite=Lax
Set-Cookie: PHPSESSID=71451bfe5ab0b9063816146e9fe04a82; path=/; HttpOnly; SameSite=Lax
Expires: Thu, 19 Nov 1981 08:52:00 GMT
Cache-Control: no-store, no-cache, must-revalidate
Pragma: no-cache
Deprecation: true
Sunset: Wed, 30 Jun 2027 23:59:59 GMT
100 16459    0 16459    0     0  2198k      0 --:--:-- --:--:-- --:--:-- 2296k
curl: Failed writing body
```

---

## 3. Exercice de la partie 6 : classement des changements

| # | Changement | Compatible ou cassant | Justification (1 phrase) |
|---|------------|-----------------------|--------------------------|
| 1 | Ajouter le champ `email` | compatible | ajouter une champ ne casse pas les utilisateur utilisent que ceux qu ils ont besoin sauf si les applis client sonst stricts sur ce cas ( ne peux pas avoir d'autres champs )  |
| 2 | Renommer `date_cmd` en `date_commande` | cassant | tout le code dans les applic des client utilisent surment deja la colonne date_cmd et le changement peut tout casser |
| 3 | Passer `montant` à un objet `{valeur, devise}` | cassant | les applic clients ne gerent peut etre pas le fait que les valeurs soint dans des objets |
| 4 | Ajouter le paramètre facultatif `?statut=` | compatible | ne change rien sauf si les clients ont mis une condition non null pour statut |
| 5 | Entourer la liste d'un objet `{ "data": [...] }` | cassant | de meme , si les clients n'ont pas gere le fait que les listes soient dans des objets ce qui peut casser |
| 6 | Renvoyer 404 au lieu d'une liste vide | compatible | c'est meme mieux je pense  |

---

## 4. Questions de réflexion

**Partie 2 — Que renvoie l'API quand la table est vide ? Est-ce du JSON valide ?**

Un tableau JSON vide [] si aucune commande n'existe. C'est du JSON valide

**Partie 7 — Pourquoi n'est-il pas nécessaire de dupliquer le SQL entre la v1 et la v2 ?**

pas besoin de dupliquer car tous les versions utilisent le meme model

**Partie 7 — Où modifier le code si une nouvelle règle de validation apparaît ? Combien de fichiers sont concernés ?**

La nouvelle regle s ajoute dans valider() , si v1 et v2 utilisent tous deux cette methode , qui lui n appelle qu un modele , les 2 versions seront tous 2 a jour

**Partie 7 — Quel changement du cahier aurait pu être ajouté à la v1 sans la casser ? Pourquoi ne l'a-t-on pas fait ?**

l'ajout de ?statut n aurait pas cassé v1 var le parametre est facultatif , on ne l a pas ajoute car les clients n'ont peut etre pas encore géré les filtres venant de l api dans leurs applications

---

## 5. Test de non-régression de la v1

| Appel testé | Réponse identique avant/après la v2 ? (oui/non) | Si non, correction apportée |
|-------------|-----------------------------------------------|-----------------------------|
| Liste | non | enveloppement des reposnes dans "data" et les parametres dans "meta" |
| Un élément | oui | |
| Élément inexistant (404) | non | Ajout des attributs "code" , "message", "champs"  |
| Création | oui | |
| Validation (400) | non | les erreurs presentent maintenant les champs incorrects en retour |
| Suppression | oui | |

---

## 6. Difficultés rencontrées

| Partie | Difficulté | Solution trouvée (ou question restée ouverte) |
|--------|------------|-----------------------------------------------|
| 1–2 | Le code de départ pointait vers `vue_commandes`, absente du schéma | Lecture redirigée vers la vue existante `v_commande`; route API enregistrée dans le routeur Flight du projet. |
| 7 | Implementation des fonctions pour les paginations | Consacre plus de temps a sa realisation |
| 7 | Oubli d importer les autress php qui cause des erreurs invisibles sur curl : +de perte de temps | utiliser le navigateur pour voir les erreurs (flight)  |

---

## 7. Usage de l'IA

L'IA est autorisée. Notez chaque usage significatif.

| Partie | Outil utilisé | Demande formulée (résumé) | Réponse utilisée telle quelle, adaptée ou rejetée ? | Vérification faite (test, lecture, curl) |
|--------|---------------|---------------------------|------------------------------------------------------|-------------------------------------------|
| 7 | Chatgpt | Peux tu me fournir les differentes appels curls pour la v1 et v2 pour GET, POST, DELETE | utilisée | resultats ok |
| 7 | Chatgpt | peux tu me faire un script sql pour inserer 100 commandes aleatoires | utilisee | insertions sans probleme |
| 7 | Chatgpt | generer la fonction lister de Model pour la v2 ( requetes sal , verification des attributs ,...) | adaptée | navigateur + curl |
| 9 | Copilot | generer la documentation de l'API | adaptee |  |

Question : citez une proposition de l'IA que vous avez dû corriger, et expliquez l'erreur.

En generant la fonction listes , il a modifie certaines valeurs des tableaux car il n avait pas la contexte de la base de donees et des valeurs retournes par le modele (car base non connue)

---

## 8. Répartition du travail dans le binôme

| Membre | Parties principalement réalisées | Parties relues ou testées pour l'autre |
|--------|----------------------------------|----------------------------------------|
| 4273 | Partie 1 - 5 | Partie 7 - 9 |
| 4031 | Partie 6 - 9 | Partie 1 - 5 |

---

## 9. Bilan

**Trois notions retenues :**

1. Le fait de versionner les routes
2. Ajouter des "alertes" quand les versions son depreciés
3. Faire les test avec curl

**Une chose à améliorer dans votre API si vous aviez deux heures de plus :**

Ajout de plus de fonctionnalites pour la v2 et etape 10  



# Les commdes api v1 -> v2

Base url : `http://localhost:8000`

Pour POST : besoin de `id_utilisateur` et `adresse_livraison` non null

## Routes v1

les reponses v1 portent les en-têtes `Deprecation: true`, `Sunset: Wed, 30 Jun 2027 23:59:59 GMT` et `Link: </api/v2>; rel="successor-version"`.
car ils sont depreciés

| Verbe | Adresse | Description | Codes |
|---|---|---|---|
| GET | `/api/v1/commandes` | Liste toutes les commandes | 200 |
| GET | `/api/v1/commandes/{id}` | Lit une commande | 200, 404 |
| POST | `/api/v1/commandes` | Crée une commande | 201, 400 |
| PUT | `/api/v1/commandes/{id}` | Modifie le client et l’adresse de livraison | 200, 400, 404 |
| DELETE | `/api/v1/commandes/{id}` | Supprime une commande | 204, 404 |

### Lister

```bash
curl -i http://localhost:8000/api/v1/commandes
```

```json
[
  {
    "id": 1,
    "id_utilisateur": 3,
    "nom": "Client Test",
    "date": "2026-12-02 09:15:00",
    "statut": "livré",
    "total": 114000,
    "adresse_livraison": "Analakely, Antananarivo"
  }
]
```

### Lire une commande

```bash
curl -i http://localhost:8000/api/v1/commandes/1
```

```json
{
  "id": 1,
  "id_utilisateur": 3,
  "nom": "Client Test",
  "date": "2026-12-02 09:15:00",
  "statut": "livré",
  "total": 114000,
  "adresse_livraison": "Analakely, Antananarivo"
}
```

Si identifiant absent, code : `404` et corps: `{"erreur":"Commande introuvable"}`.

### Créer

```bash
curl -i -X POST http://localhost:8000/api/v1/commandes \
  -H 'Content-Type: application/json' \
  -d '{"id_utilisateur":3,"adresse_livraison":"Adresse test v1"}'
```

Réponse `201` avec un en-tête `Location: /api/v1/commandes/{id}` et une commande créée :

```json
{
  "id": 12,
  "id_utilisateur": 3,
  "nom": "Client Test",
  "date": "2026-12-18 10:00:00",
  "statut": "commandé",
  "total": 0,
  "adresse_livraison": "Adresse test v1"
}
```

### Modifier

```bash
curl -i -X PUT http://localhost:8000/api/v1/commandes/1 \
  -H 'Content-Type: application/json' \
  -d '{"id_utilisateur":3,"adresse_livraison":"Nouvelle adresse v1"}'
```

Réponse `200` : la commande modifiée, dans le même format que la réponse de lecture. Un corps invalide renvoie `400`; un identifiant absent renvoie `404`.

```json
{
  "id": 1,
  "id_utilisateur": 3,
  "nom": "Client Test",
  "date": "2026-12-02 09:15:00",
  "statut": "livré",
  "total": 114000,
  "adresse_livraison": "Nouvelle adresse v1"
}
```

### Supprimer

```bash
curl -i -X DELETE http://localhost:8000/api/v1/commandes/12
```

Réponse `204 No Content`, sans corps. Si l’identifiant n’existe pas, la réponse est `404` avec `{"erreur":"Commande introuvable"}`.

## Routes v2

| Verbe | Adresse | Description | Codes |
|---|---|---|---|
| GET | `/api/v2/commandes` | Liste les commandes avec pagination et filtre optionnel | 200 |
| GET | `/api/v2/commandes/{id}` | Lit une commande | 200, 404 |
| POST | `/api/v2/commandes` | Crée une commande | 201, 400 |
| PUT | `/api/v2/commandes/{id}` | Modifie le client et l’adresse de livraison | 200, 400, 404 |
| DELETE | `/api/v2/commandes/{id}` | Supprime une commande | 204, 404 |

Pour la liste, `page` vaut au minimum 1 (défaut : `1`) et `limite` est comprise entre 1 et 100 (défaut : `10`). `statut` est facultatif. `meta.total` compte toutes les commandes correspondant au filtre, sans tenir compte de la page.

### Lister, filtrer et paginer

```bash
curl -i 'http://localhost:8000/api/v2/commandes?page=1&limite=5&statut=command%C3%A9'
```

```json
{
  "data": [
    {
      "id": 4,
      "client": "Client Test 2",
      "montant": { "valeur": 32000, "devise": "MGA" },
      "statut": "commandé",
      "date_commande": "2026-12-09 16:45:00"
    }
  ],
  "meta": { "page": 1, "limite": 5, "total": 27 }
}
```

La liste est triée par identifiant croissant. Les nombres de résultats et les données dépendent de la base.

### Lire une commande

```bash
curl -i http://localhost:8000/api/v2/commandes/1
```

Réponse actuelle `200` :

```json
{
  "id": 1,
  "id_utilisateur": 3,
  "nom": "Client Test",
  "date": "2026-12-02 09:15:00",
  "statut": "livré",
  "total": 114000,
  "adresse_livraison": "Analakely, Antananarivo"
}
```

Un identifiant absent renvoie `404` :

```json
{
  "erreur": {
    "code": "NOT_FOUND",
    "message": "Commande introuvable",
    "champs": []
  }
}
```

### Créer

```bash
curl -i -X POST http://localhost:8000/api/v2/commandes \
  -H 'Content-Type: application/json' \
  -d '{"id_utilisateur":3,"adresse_livraison":"Adresse test v2"}'
```

Réponse actuelle `201` (le corps conserve les champs bruts du modèle) :

```json
{
  "id": 12,
  "id_utilisateur": 3,
  "nom": "Client Test",
  "date": "2026-12-18 10:00:00",
  "statut": "commandé",
  "total": 0,
  "adresse_livraison": "Adresse test v2"
}
```

Le contrôleur actuel renvoie aussi `Location: /api/v1/commandes/{id}` pour cette création.

### Modifier

```bash
curl -i -X PUT http://localhost:8000/api/v2/commandes/1 \
  -H 'Content-Type: application/json' \
  -d '{"id_utilisateur":3,"adresse_livraison":"Nouvelle adresse v2"}'
```

Réponse `200` actuelle (le contrôleur renvoie les champs bruts du modèle) :

```json
{
  "id": 1,
  "id_utilisateur": 3,
  "nom": "Client Test",
  "date": "2026-12-02 09:15:00",
  "statut": "livré",
  "total": 114000,
  "adresse_livraison": "Nouvelle adresse v2"
}
```

Un identifiant absent renvoie `404` au format d’erreur v2.

### Supprimer

```bash
curl -i -X DELETE http://localhost:8000/api/v2/commandes/12
```

Réponse `204 No Content`, sans corps. Un identifiant absent renvoie `404` au format d’erreur v2.

Une erreur de validation v2 renvoie `400` avec les erreurs regroupées par champ :

```json
{
  "erreur": {
    "code": "VALIDATION",
    "message": "Les donnees fournies sont invalides.",
    "champs": {
      "id_utilisateur": "utilisateur inexistant",
      "adresse_livraison": "obligatoire"
    }
  }
}
```

## Différences entre les versions

| Changement | v1 | v2 |
|---|---|---|
| Enveloppe de liste | Tableau JSON brut | Objet `{ "data": [...], "meta": {...} }` |
| Champ date dans la liste | `date` | `date_commande` |
| Montant dans la liste | Entier en MGA | Objet `{ "valeur": ..., "devise": "MGA" }` |
| Pagination | Aucune | `page` et `limite`, métadonnées dans `meta` |
| Filtre | Aucun | Paramètre `statut` |
| Erreur de validation | Message simple dans `erreur` | `code`, `message` et détail `champs` dans `erreur` |

**Écart actuel à connaître :** le presenter et l’enveloppe v2 sont appliqués à la liste. Les routes v2 de lecture, création et modification renvoient encore les champs bruts du modèle ; la création indique actuellement une URL v1 dans son en-tête `Location`.

## Dépréciation et retrait de la v1

- Dépréciation annoncée : **18 décembre 2026**
- Retrait prévu (`Sunset`) : **30 juin 2027 à 23:59:59 GMT**.
- En-têtes v1 observés : `Deprecation: true`, `Sunset: Wed, 30 Jun 2027 23:59:59 GMT`, `Link: </api/v2>; rel="successor-version"`.

## Migrer un client v1 vers v2

1. Remplacer `/api/v1` par `/api/v2`.
2. Pour la liste, lire les commandes dans `data` et les informations de pagination dans `meta`.
3. Utiliser `date_commande` et lire le montant dans `montant.valeur` avec sa devise.
4. Envoyer `page`, `limite` et éventuellement `statut` pour filtrer la liste.
5. Adapter le traitement des erreurs de validation à `erreur.code`, `erreur.message` et `erreur.champs`.

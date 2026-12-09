# Aesthetica : todo détaillée (Flight PHP + SQLite)

- **Personne A** : espace client (visiteur et client), plus le socle commun
- **Personne B** : espace gestionnaire et admin

Chaque tâche indique le fichier et la -lien- route concernés. « — » signifie qu'aucune route n'est touchée.

---

## Sommaire

1. Répartition et règles communes
2. Phase 0 (ensemble)
3. Todo de la personne A
4. Todo de la personne B
5. Synchronisation et recette finale
6. Récapitulatif des routes

---

# 1. Répartition et règles communes

## 1.1 Qui fait quoi

| | A : espace client | B : espace gestion et admin |
|---|---|---|
| Sprint 1 | Socle, auth, middlewares, accueil, catalogue client | Modèles `Categorie`, `Produit`, `Stock`, CRUD catégories et produits |
| Sprint 2 | Panier, paiement factice, commandes client | Approvisionnement, ruptures, dashboard |
| Sprint 3 | Profil, revue de sécurité de ses routes | Commandes gestionnaire, historique, utilisateurs, revue de sécurité de ses routes |

## 1.2 Propriété des fichiers

| Zone | A | B |
|---|---|---|
| Routes | `app/routes/a_*.php` | `app/routes/b_*.php` |
| Vues | `views/layout/` (sauf `menu_gestion.php`), `views/auth/`, `views/client/`, `views/erreurs/` | `views/gestion/`, `views/admin/`, `views/layout/menu_gestion.php` |
| Modèles | `User`, `Commande` | `Categorie`, `Produit`, `Stock`, `Mouvement`, `CommandeListe`, `Stats`, `UserAdmin` |
| Contrôleurs | `Home`, `Auth`, `Catalogue`, `Panier`, `Commande`, `Profil` | `Categorie`, `Produit`, `Stock`, `Dashboard`, `GestionCommande`, `User` |
| Autres | `public/index.php`, `app/middleware/`, `app/helpers/`, `public/css/style.css`, `public/js/form.js` | `public/css/gestion.css`, `public/js/confirm.js`, `public/js/dashboard.js` |

Les chemins `views/`, `models/`, `controllers/`, `middleware/`, `helpers/`, `routes/` sont tous sous `app/`.

## 1.3 Contrats à figer

| Sujet | Convention |
|---|---|
| Session | `$_SESSION['user_id']`, `$_SESSION['role']` (`client` / `gestionnaire` / `admin`) |
| Panier | `$_SESSION['panier'][id_produit] = quantite` |
| Flash | `flash('success'\|'error'\|'info', $message)` |
| CSRF | `csrf_field()` dans chaque formulaire POST, vérification globale |
| Validation | `validate($data, $regles)` retourne `$erreurs`, `old()` repopule les champs |
| Pagination | `paginate($total, $page, $parPage)` retourne offset + nombre de pages |

## 1.4 Fonctions partagées (signatures figées)

| Fonction | Écrite par | Utilisée par |
|---|---|---|
| `Categorie::actives()` | B | A (accueil, filtres) |
| `Produit::find($id)` (retourne aussi les inactifs, avec `actif`) | B | A, B |
| `Produit::liste($filtres, $page)` retourne `['items', 'total']` | B | A, B |
| `Produit::prixActuel($id)` | B | A, B |
| `Stock::actuel($idProduit)` | B | A, B |
| `Commande::creer($idUser, $panier)` retourne l'id | A | A |
| `Commande::changerStatut($id, $statut, $role)` | A | A, B |
| `Commande::find($id, $idUser = null)` | A | A, B |
| `Commande::lignes($id)`, `Commande::historiqueStatuts($id)` | A | A, B |

## 1.5 Règles Git

- Une branche par fonctionnalité (`feat/a-auth`, `feat/b-produits`, ...)
- Merge dans `dev` par pull request relue par l'autre
- `main` ne reçoit que du code testé
- Point de 10 min par jour : fini, en cours, bloqué
- On ne modifie pas le fichier de l'autre : on lui demande, ou on passe par une pull request dédiée

---

# 2. Phase 0 (ensemble, avant les sprints)

- [ok] **P1** Créer le dépôt, les branches `main` et `dev`
  - `.gitignore` (ignorer `vendor/`, `database/*.db`, `public/uploads/*`, logs) · -lien- —
- [ok] **P2** `composer require flightphp/core`, autoload `classmap` sur `app/` (relancer `composer dump-autoload` après chaque nouvelle classe)
  - `composer.json` · -lien- —
- [ok] **P3** Créer l'arborescence (voir 1.2)
  - `app/`, `public/`, `database/` · -lien- —
- [ok] **P4** Écrire le schéma :
  - `commande` : ajouter `id_user` (FK vers `user`)
  - `commande_status` : colonne `id_statut_commande`
  - `produit` : `description`, `image_path`, `actif` (défaut 1), `stock_alerte`
  - `categorie` : `actif` (défaut 1)
  - `user` : `email` en `UNIQUE`, `password` en `TEXT`, date d'inscription
  - `login_attempts(email, date)`
  - Index : `prix_produit(id_produit, date)`, `commande(id_user)`, `commande_status(id_commande, date)`
  - `database/schema.sql` · -lien- —
- [ok] **P5** Données de test : statuts, 1 admin, 1 gestionnaire, 1 client, catégories, produits, prix, stock, commandes fictives (statuts variés, plusieurs mois)
  - `database/seed.sql` · -lien- —
- [ok] **P6** Connexion PDO
  - `app/config/db.php` · -lien- —
- [ ] **P7** Décider la règle du chiffre d'affaires : commandes **non annulées** ou seulement **livrées**
  - ce document · -lien- —
- [ ] **P8** Valider les contrats (1.3 et 1.4)
  - ce document · -lien- —

```php
$pdo = new PDO('sqlite:' . __DIR__ . '/../../database/aesthetica.db');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
$pdo->exec('PRAGMA foreign_keys = ON');
Flight::set('db', $pdo);
```

Toute modification ultérieure du schéma demande l'accord des deux, avec `seed.sql` mis à jour dans le même commit.

---

# 3. Todo de la personne A : espace client

## Sprint 1 : socle, accès, catalogue

### A1. Point d'entrée

- [ok] **A1.1** `session_start()`, cookie `httponly` et `samesite=Lax`
  - `public/index.php` · -lien- toutes
- [ok] **A1.2** Fuseau horaire `date_default_timezone_set('Indian/Antananarivo')`
  - `public/index.php` · -lien- toutes
- [ok] **A1.3** `display_errors=0` en production, erreurs écrites dans un log
  - `public/index.php` · -lien- toutes
- [ok] **A1.4** Chargement automatique des routes, pour que B n'ait jamais à toucher `index.php`
  - `public/index.php` · -lien- toutes

```php
foreach (glob(__DIR__ . '/../app/routes/*.php') as $fichier) {
    require $fichier;
}
```

### A2. Helpers communs (B en dépend)

- [ok] **A2.1** `flash()` : stocke en session, affiche une fois, supprime
  - `app/helpers/flash.php` · -lien- —
- [ ] **A2.2** `csrf_field()` et token `bin2hex(random_bytes(32))`
  - `app/helpers/csrf.php` · -lien- —
- [ ] **A2.3** Vérification CSRF avec `hash_equals` sur toutes les requêtes POST (filtre global `Flight::before('start', ...)`)
  - `app/middleware/CsrfMiddleware.php`, `public/index.php` · -lien- tous les `POST`
- [ok] **A2.4** `validate()` (requis, longueur, email, nombre positif) et `old()`
  - `app/helpers/validation.php` · -lien- —
- [ok] **A2.5** `paginate()`, avec conservation de la query string
  - `app/helpers/pagination.php` · -lien- —
- [ok] **A2.6** `e()` pour `htmlspecialchars($x, ENT_QUOTES)`
  - `app/helpers/html.php` · -lien- —
- [ok] **A2.7** Désactiver le bouton à la soumission (anti double envoi, indicateur de chargement)
  - `public/js/form.js` · -lien- tous les formulaires

### A3. Layout et navigation

- [ok] **A3.1** En-tête et pied de page
  - `views/layout/header.php`, `views/layout/footer.php`, `public/css/style.css` · -lien- —
- [ok] **A3.2** Zone de messages flash : icône + texte, bouton de fermeture, pas de disparition avant 5 s
  - `views/layout/header.php` · -lien- —
- [ok] **A3.3** Menu visiteur (Produits, Panier, Connexion, Inscription) et client (Produits, Panier, Mes commandes, Mon profil, Déconnexion)
  - `views/layout/menu.php` · -lien- —
- [ok] **A3.4** Inclure `menu_gestion.php` (fichier de B) si le rôle est gestionnaire ou admin
  - `views/layout/menu.php` · -lien- —
- [ok] **A3.5** Surligner le lien actif
  - `views/layout/menu.php` · -lien- —

### A4. Pages d'erreur

- [ok] **A4.1** Page 404
  - `views/erreurs/404.php`, `public/index.php` (`Flight::map('notFound', ...)`) · -lien- URL inconnues
- [ok] **A4.2** Page 403
  - `views/erreurs/403.php` · -lien- accès refusés
- [ok] **A4.3** Page « Une erreur est survenue » ; capture aussi les `PDOException`, détail dans le log uniquement
  - `views/erreurs/500.php`, `public/index.php` (`Flight::map('error', ...)`) · -lien- toutes

### A5. Authentification

- [ok] **A5.1** Modèle utilisateur : recherche par id/email et création (`getById`, `getByEmail`, `create`)
  - `models/User.php` · -lien- —
- [ok] **A5.2** Formulaire d'inscription : nom, email, numéro, mot de passe, confirmation
  - `views/auth/register.php` · -lien- `GET /inscription`
- [ok] **A5.3** Inscription : valider, vérifier l'email unique, `password_hash`, `role = 'client'` forcé côté serveur
  - `controllers/AuthController.php` (`register`), `routes/a_auth.php` · -lien- `POST /inscription`
- [ok] **A5.4** Formulaire de connexion
  - `views/auth/login.php` · -lien- `GET /connexion`
- [ok] **A5.5** Connexion : `password_verify`, régénérer l'identifiant de session, conserver le panier
  - `controllers/AuthController.php` (`login`) · -lien- `POST /connexion`
- [ok] **A5.6** Message d'erreur unique : « Email ou mot de passe incorrect »
  - `controllers/AuthController.php` · -lien- `POST /connexion`
- [ ] **A5.7** Blocage de 5 min après 5 échecs (table `login_attempts`)
  - `controllers/AuthController.php`, `models/User.php` · -lien- `POST /connexion`
- [ok] **A5.8** Redirection selon le rôle : client vers `/produits`, gestionnaire et admin vers `/gestion/dashboard`
  - `controllers/AuthController.php` · -lien- `POST /connexion`
- [ok] **A5.9** Déconnexion : invalider la session Flight et rediriger
  - `controllers/AuthController.php` (`logout`) · -lien- `POST /deconnexion`

### A6. Autorisation (jalon J1)

- [ok] **A6.1** Rediriger vers `/login` si non connecté
  - `middleware/AuthMiddleware.php` · -lien- routes protégées
- [ok] **A6.2** Recharger le rôle depuis la base à chaque requête protégée
  - `middleware/AuthMiddleware.php` · -lien- routes protégées
- [ok] **A6.3** Hiérarchie `client = 1`, `gestionnaire = 2`, `admin = 3` ; 403 si insuffisant
  - `middleware/RoleMiddleware.php` · -lien- `/gestion/*`, `/admin/*`

```php
class RoleMiddleware {
    private const NIVEAUX = ['client' => 1, 'gestionnaire' => 2, 'admin' => 3];
    public function __construct(private string $requis) {}
    public function before(array $params): void {
        $role = $_SESSION['role'] ?? null;
        if ((self::NIVEAUX[$role] ?? 0) < self::NIVEAUX[$this->requis]) {
            Flight::halt(403, Flight::view()->fetch('erreurs/403'));
        }
    }
}
```

### A7. Accueil et catalogue (après JB1)

- [ok] **A7.1** Accueil : produits récents et accès aux catégories
  - `controllers/HomeController.php`, `views/client/accueil.php`, `routes/a_catalogue.php` · -lien- `GET /`
- [ok] **A7.2** Grille de cartes : image, nom, prix actuel, bouton « Voir »
  - `controllers/CatalogueController.php` (`index`), `views/client/produits.php` · -lien- `GET /produits`
- [ok] **A7.3** Filtres `q`, `categorie`, `prix_min`, `prix_max`, `page`, en forçant `actif = 1`
  - `controllers/CatalogueController.php`, `views/client/produits.php` · -lien- `GET /produits`
- [ok] **A7.4** Pagination conservant les filtres
  - `views/client/produits.php` · -lien- `GET /produits`
- [ok] **A7.5** Message « Aucun produit ne correspond à votre recherche »
  - `views/client/produits.php` · -lien- `GET /produits`
- [ok] **A7.6** Détail : image, nom, description, catégorie, prix, stock disponible
  - `controllers/CatalogueController.php` (`detail`), `views/client/produit_detail.php` · -lien- `GET /produits/@id`
- [ok] **A7.7** Produit inexistant ou inactif : 404
  - `controllers/CatalogueController.php` · -lien- `GET /produits/@id`
- [ok] **A7.8** Fil d'Ariane (Accueil > Catégorie > Produit) et « Retour aux produits » avec les filtres
  - `views/client/produit_detail.php` · -lien- `GET /produits/@id`

## Sprint 2 : panier et commandes

### A8. Panier

- [ok] **A8.1** Page panier avec lignes, sous-totaux, total et état « panier vide »
  - `controllers/PanierController.php`, `views/client/panier.php`, `routes/a_panier.php` · -lien- `GET /panier`
- [ok] **A8.2** Bouton « Ajouter au panier », quantité limitée au stock
  - `views/client/produit_detail.php` · -lien- `POST /panier/ajouter`
- [ok] **A8.3** Ajouter : refuser un produit inactif ou une quantité supérieure au stock
  - `controllers/PanierController.php` (`ajouter`) · -lien- `POST /panier/ajouter`
- [ok] **A8.4** Modifier la quantité, avec les mêmes contrôles
  - `controllers/PanierController.php` (`modifier`) · -lien- `POST /panier/modifier`
- [ok] **A8.5** Retirer une ligne
  - `controllers/PanierController.php` (`retirer`) · -lien- `POST /panier/retirer`
- [ok] **A8.6** Vider le panier
  - `controllers/PanierController.php` (`vider`) · -lien- `POST /panier/vider`

### A9. Paiement factice et création de commande

- [ok] **A9.1** Visiteur : redirection vers `/login` en gardant le panier, puis retour au paiement
  - `routes/a_panier.php`, `controllers/AuthController.php` · -lien- `GET /panier/valider`
- [ok] **A9.2** Page de simulation : récapitulatif, mode de paiement, bouton « Payer »
  - `views/client/paiement.php` · -lien- `GET /panier/valider`
- [ok] **A9.3** `CommandeModel::creer` dans une **transaction PDO** :
  - revérifier le stock et l'état actif de chaque produit
  - insérer `commande`
  - insérer `commande_fille` avec le **prix figé**
  - insérer le statut « commandé »
  - insérer les `mouvement_stock` de type `sortie`
  - `models/Commande.php` · -lien- `POST /panier/valider`
- [ok] **A9.4** Vider le panier, message de confirmation, redirection vers le détail
  - `controllers/PanierController.php` (`valider`) · -lien- `POST /panier/valider`

### A10. Statuts (jalon J2)

- [ok] **A10.1** `find`, `lignes`, `historiqueStatuts` avec des JOIN, sans requête dans une boucle
  - `models/Commande.php` · -lien- —
- [ok] **A10.2** `changerStatut` n'autorise que :
  - `commandé → en cours` (gestionnaire ou admin)
  - `commandé → annulé` (client)
  - `en cours → livré` (gestionnaire ou admin)
  - `models/Commande.php` · -lien- —
- [ok] **A10.3** Chaque changement ajoute une ligne `commande_statut` avec date et heure
  - `models/Commande.php` · -lien- —
- [ok] **A10.4** Annulation : statut « annulé » + mouvements d'`entree` de compensation, dans une transaction
  - `models/Commande.php` · -lien- —

### A11. Mes commandes

- [ok] **A11.1** Historique : date, total, statut courant, lien détail, filtré sur l'utilisateur connecté
  - `controllers/CommandeController.php` (`index`), `views/client/commandes.php`, `routes/a_commandes.php` · -lien- `GET /mes-commandes`
- [ok] **A11.2** Pagination et message si aucune commande
  - `views/client/commandes.php` · -lien- `GET /mes-commandes`
- [ok] **A11.3** Détail : produits, quantités, prix figés, sous-totaux, total, historique des statuts, bouton « Retour »
  - `controllers/CommandeController.php` (`detail`), `views/client/commande_detail.php` · -lien- `GET /mes-commandes/@id`
- [ok] **A11.4** Commande inexistante ou appartenant à un autre client : 404
  - `controllers/CommandeController.php` · -lien- `GET /mes-commandes/@id`
- [ok] **A11.5** Bouton « Annuler » visible seulement à l'état « commandé »
  - `views/client/commande_detail.php` · -lien- `GET /mes-commandes/@id`
- [ok] **A11.6** Annuler : vérifier le propriétaire, appeler `changerStatut` avec le rôle `client`, message
  - `controllers/CommandeController.php` (`annuler`) · -lien- `POST /mes-commandes/@id/annuler`

## Sprint 3 : profil et sécurité

### A12. Profil (commun aux 3 rôles)

- [ok] **A12.1** Page avec deux formulaires séparés (infos, mot de passe)
  - `controllers/ProfilController.php`, `views/client/profil.php`, `routes/a_compte.php` · -lien- `GET /mon-compte`
- [ok] **A12.2** Modifier nom, email, numéro ; email unique hors soi-même ; jamais la colonne `role`
  - `controllers/ProfilController.php`, `models/User.php` · -lien- `POST /mon-compte`
- [ok] **A12.3** Mot de passe : vérifier l'ancien, hasher le nouveau, régénérer l'identifiant de session
  - `controllers/ProfilController.php`, `models/User.php` · -lien- `POST /mon-compte/mot-de-passe`
- [ok] **A12.4** L'id modifié vient de la session, jamais de l'URL ni d'un champ caché
  - `controllers/ProfilController.php` · -lien- `POST /mon-compte*`

### A13. Finitions

- [ok] **A13.1** Messages après inscription, connexion, panier, commande, annulation, profil
  - contrôleurs de A · -lien- `POST` de A
- [ok] **A13.2** Boutons « Enregistrer » et « Annuler » sur ses formulaires, erreurs par champ, champs repeuplés
  - `views/auth/`, `views/client/` · -lien- formulaires de A
- [ok] **A13.3** Revue : CSRF, contrôle d'accès, sorties échappées
  - `routes/a_*.php`, vues de A · -lien- routes de A

---

# 4. Todo de la personne B : espace gestion et admin

Les routes `/gestion/*` exigent le rôle gestionnaire, les routes `/admin/*` le rôle admin. Avant J1, coder sans middleware ; après J1, l'ajouter sur chaque groupe.

## Sprint 1 : modèles et CRUD

### B1. Modèles partagés (jalon JB1, à livrer en premier)

- [ ] **B1.1** `Categorie::actives`, `find`, `creer`, `modifier`
  - `models/Categorie.php` · -lien- —
- [ ] **B1.2** `Produit::find`, `prixActuel` (dernière date ≤ maintenant)
  - `models/Produit.php` · -lien- —
- [ ] **B1.3** `Produit::liste` : recherche, catégorie, prix min et max, actif, pagination, `COUNT(*)`, requêtes préparées
  - `models/Produit.php` · -lien- —
- [ ] **B1.4** `Stock::actuel` (la quantité d'un `ajustement` est stockée signée)
  - `models/Stock.php` · -lien- —

Le filtre de prix porte sur une colonne calculée : il faut une sous-requête englobante. `:maintenant` est fourni par PHP, car `datetime('now')` de SQLite est en UTC (3 h de décalage avec Madagascar).

```sql
SELECT * FROM (
  SELECT p.*, c.nom AS categorie,
    (SELECT prix FROM prix_produit pp
      WHERE pp.id_produit = p.id AND pp.date <= :maintenant
      ORDER BY pp.date DESC LIMIT 1) AS prix_actuel
  FROM produit p JOIN categorie c ON c.id = p.id_categorie
  WHERE p.actif = :actif   -- 1 côté client ; 0 ou 1 selon le filtre côté gestion
    AND (:q = '' OR p.nom LIKE '%' || :q || '%')
    AND (:cat = 0 OR p.id_categorie = :cat)
)
WHERE (:min IS NULL OR prix_actuel >= :min)
  AND (:max IS NULL OR prix_actuel <= :max)
LIMIT :limit OFFSET :offset;
```

```sql
SELECT COALESCE(SUM(CASE type WHEN 'sortie' THEN -quantite ELSE quantite END), 0) AS stock
FROM mouvement_stock WHERE id_produit = ?;
```

### B2. Navigation gestion

- [ ] **B2.1** Entrées gestionnaire : Dashboard, Produits, Catégories, Commandes, Approvisionnement ; admin : + Utilisateurs
  - `views/layout/menu_gestion.php` · -lien- —
- [ ] **B2.2** Styles des écrans de gestion
  - `public/css/gestion.css` · -lien- `/gestion/*`, `/admin/*`
- [ ] **B2.3** Protéger tous les groupes (après J1)
  - `routes/b_*.php` · -lien- `/gestion/*`, `/admin/*`

```php
Flight::group('/gestion', function () {
    Flight::route('GET /dashboard', [DashboardController::class, 'index']);
}, [new AuthMiddleware(), new RoleMiddleware('gestionnaire')]);
```

### B3. Catégories

- [ ] **B3.1** Liste avec filtre actives/inactives et état vide
  - `controllers/CategorieController.php`, `views/gestion/categories.php`, `routes/b_categories.php` · -lien- `GET /gestion/categories`
- [ ] **B3.2** Formulaire de création
  - `views/gestion/categorie_form.php` · -lien- `GET /gestion/categories/nouveau`
- [ ] **B3.3** Enregistrer la création
  - `controllers/CategorieController.php` · -lien- `POST /gestion/categories`
- [ ] **B3.4** Formulaire d'édition
  - `views/gestion/categorie_form.php` · -lien- `GET /gestion/categories/@id/modifier`
- [ ] **B3.5** Enregistrer la modification
  - `controllers/CategorieController.php` · -lien- `POST /gestion/categories/@id`
- [ ] **B3.6** Suppression avec confirmation : refuser si produits actifs ; désactiver s'il n'y a que des inactifs ; supprimer si vide
  - `controllers/CategorieController.php`, `public/js/confirm.js` · -lien- `POST /gestion/categories/@id/supprimer`
- [ ] **B3.7** Réactiver
  - `controllers/CategorieController.php` · -lien- `POST /gestion/categories/@id/reactiver`

### B4. Produits

- [ ] **B4.1** Liste avec recherche, filtre actifs/inactifs, pagination, état vide
  - `controllers/ProduitController.php`, `views/gestion/produits.php`, `routes/b_produits.php` · -lien- `GET /gestion/produits`
- [ ] **B4.2** Détail gestion, avec « Retour à la liste » conservant les filtres
  - `views/gestion/produit_detail.php` · -lien- `GET /gestion/produits/@id`
- [ ] **B4.3** Formulaire : nom, catégorie, description, prix, image, stock d'alerte (`multipart/form-data`)
  - `views/gestion/produit_form.php` · -lien- `GET /gestion/produits/nouveau`
- [ ] **B4.4** Créer le produit et son premier prix
  - `controllers/ProduitController.php`, `models/Produit.php` · -lien- `POST /gestion/produits`
- [ ] **B4.5** Formulaire d'édition prérempli
  - `views/gestion/produit_form.php` · -lien- `GET /gestion/produits/@id/modifier`
- [ ] **B4.6** Modifier ; un nouveau prix ajoute une ligne dans `prix_produit` sans écraser l'ancienne
  - `controllers/ProduitController.php`, `models/Produit.php` · -lien- `POST /gestion/produits/@id`
- [ ] **B4.7** Upload : `UPLOAD_ERR_OK`, 2 Mo max, type réel avec `finfo` (jpeg, png, webp), nom aléatoire
  - `controllers/ProduitController.php`, `public/uploads/` · -lien- `POST /gestion/produits`, `POST /gestion/produits/@id`
- [ ] **B4.8** Stocker seulement le chemin ; supprimer l'ancienne image si remplacée
  - `controllers/ProduitController.php` · -lien- `POST /gestion/produits/@id`
- [ ] **B4.9** Suppression avec confirmation : désactiver si le produit a des commandes ou des mouvements ; sinon supprimer ses prix puis le produit, dans une transaction
  - `controllers/ProduitController.php`, `models/Produit.php`, `public/js/confirm.js` · -lien- `POST /gestion/produits/@id/supprimer`
- [ ] **B4.10** Réactiver
  - `controllers/ProduitController.php` · -lien- `POST /gestion/produits/@id/reactiver`

```php
$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime  = $finfo->file($_FILES['image']['tmp_name']);
$ext   = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
if (!$ext || $_FILES['image']['size'] > 2 * 1024 * 1024) { /* erreur */ }
$nom = bin2hex(random_bytes(8)) . '.' . $ext;
```

## Sprint 2 : stock et dashboard

### B5. Approvisionnement et ruptures

- [ ] **B5.1** Liste des entrées avec filtres produit et date, pagination, état vide
  - `controllers/StockController.php`, `models/Mouvement.php`, `views/gestion/approvisionnements.php`, `routes/b_stock.php` · -lien- `GET /gestion/approvisionnements`
- [ ] **B5.2** Formulaire : produit, quantité, date
  - `views/gestion/approvisionnement_form.php` · -lien- `GET /gestion/approvisionnements/nouveau`
- [ ] **B5.3** Valider (quantité positive) et insérer un mouvement `entree`
  - `controllers/StockController.php`, `models/Mouvement.php` · -lien- `POST /gestion/approvisionnements`
- [ ] **B5.4** Alerte de rupture (`stock ≤ stock_alerte`) dans la liste des produits
  - `views/gestion/produits.php` · -lien- `GET /gestion/produits`

### B6. Tableau de bord (sur les commandes du seed)

- [ ] **B6.1** Page et filtre mois/année (mois courant par défaut), période en titre
  - `controllers/DashboardController.php`, `views/gestion/dashboard.php`, `routes/b_dashboard.php` · -lien- `GET /gestion/dashboard`
- [ ] **B6.2** `Stats::chiffreAffaires($debut, $fin)`, seule fonction de calcul du CA (règle P7)
  - `models/Stats.php` · -lien- —
- [ ] **B6.3** Indicateurs : CA, nombre de commandes, produits en rupture
  - `models/Stats.php`, `views/gestion/dashboard.php` · -lien- `GET /gestion/dashboard`
- [ ] **B6.4** Top 10 des produits : nom, quantité vendue, CA
  - `models/Stats.php`, `views/gestion/dashboard.php` · -lien- `GET /gestion/dashboard`
- [ ] **B6.5** Courbe du CA par jour (mois) ou par mois (année), Chart.js
  - `models/Stats.php`, `public/js/dashboard.js` · -lien- `GET /gestion/dashboard`
- [ ] **B6.6** Camembert du CA par catégorie
  - `models/Stats.php`, `public/js/dashboard.js` · -lien- `GET /gestion/dashboard`
- [ ] **B6.7** Raccourcis : commandes à traiter, ruptures, nouvel approvisionnement
  - `views/gestion/dashboard.php` · -lien- `GET /gestion/dashboard`

## Sprint 3 : commandes et administration

### B7. Commandes côté gestionnaire (après J2)

- [ ] **B7.1** Liste avec statut courant (dernière ligne de `commande_status`) et état vide
  - `controllers/GestionCommandeController.php`, `models/CommandeListe.php`, `views/gestion/commandes.php`, `routes/b_commandes.php` · -lien- `GET /gestion/commandes`
- [ ] **B7.2** Filtres statut, mois-année, produit, catégorie ; pagination conservant les filtres
  - `models/CommandeListe.php`, `views/gestion/commandes.php` · -lien- `GET /gestion/commandes`
- [ ] **B7.3** Tri par colonne avec liste blanche
  - `models/CommandeListe.php` · -lien- `GET /gestion/commandes`
- [ ] **B7.4** Détail avec les fonctions de A (`find`, `lignes`, `historiqueStatuts`), 404 si absent, « Retour à la liste »
  - `controllers/GestionCommandeController.php`, `views/gestion/commande_detail.php` · -lien- `GET /gestion/commandes/@id`
- [ ] **B7.5** Boutons « Mettre en cours » et « Marquer livré » selon le statut
  - `views/gestion/commande_detail.php` · -lien- `GET /gestion/commandes/@id`
- [ ] **B7.6** Appeler `Commande::changerStatut` avec `$_SESSION['role']`, sans réécrire la règle ; message
  - `controllers/GestionCommandeController.php` · -lien- `POST /gestion/commandes/@id/statut`

### B8. Historique par période

- [ ] **B8.1** Filtre mois + année (`strftime('%Y-%m', date)`)
  - `controllers/GestionCommandeController.php`, `models/CommandeListe.php`, `views/gestion/historique.php` · -lien- `GET /gestion/historique`
- [ ] **B8.2** Total de la période en pied de tableau, avec la même règle de CA
  - `views/gestion/historique.php`, `models/Stats.php` · -lien- `GET /gestion/historique`
- [ ] **B8.3** Vérifier la cohérence des totaux entre dashboard et historique avec les vraies commandes
  - `models/Stats.php`, `models/CommandeListe.php` · -lien- `GET /gestion/dashboard`, `GET /gestion/historique`

### B9. Utilisateurs (admin uniquement)

- [ ] **B9.1** Liste : nom, email, rôle, date ; recherche, pagination, état vide
  - `controllers/UserController.php`, `models/UserAdmin.php`, `views/admin/users.php`, `routes/b_users.php` · -lien- `GET /admin/utilisateurs`
- [ ] **B9.2** Formulaire de changement de rôle
  - `views/admin/user_role.php` · -lien- `GET /admin/utilisateurs/@id/role`
- [ ] **B9.3** Enregistrer, avec liste blanche des rôles
  - `controllers/UserController.php`, `models/UserAdmin.php` · -lien- `POST /admin/utilisateurs/@id/role`
- [ ] **B9.4** Interdire à un admin de modifier son propre rôle
  - `controllers/UserController.php` · -lien- `POST /admin/utilisateurs/@id/role`

### B10. Finitions

- [ ] **B10.1** Messages après CRUD, approvisionnement, statut, rôle
  - contrôleurs de B · -lien- `POST` de B
- [ ] **B10.2** Boutons « Enregistrer » et « Annuler », erreurs par champ, champs repeuplés
  - `views/gestion/`, `views/admin/` · -lien- formulaires de B
- [ ] **B10.3** Revue : CSRF, rôles, sorties échappées
  - `routes/b_*.php`, vues de B · -lien- routes de B

---

# 5. Synchronisation et recette finale

## 5.1 Jalons

| Jalon | Livré par | Contenu | Débloque |
|---|---|---|---|
| JB1 | B | `Categorie`, `Produit`, `Stock` dans `dev` | Catalogue client et panier de A |
| J1 | A | Layout, helpers, auth, middlewares dans `dev` | Protection et formulaires de B |
| J2 | A | `Commande` complet | Écrans de commandes de B |
| J3 | A + B | Flux complet testé | Recette |

En attendant JB1, A fait les sections A1 à A6. En attendant J1, B code ses routes sans protection et ses formulaires sans helpers, puis les complète.

## 5.2 Recette (ensemble)

- [ ] Parcours : inscription → connexion → achat → passage « en cours » (annulation bloquée) → livré → dashboard à jour
- [ ] Second parcours : achat → annulation → stock restauré
- [ ] CSRF et rôle vérifiés sur toutes les routes POST
- [ ] 404 et 403 sur identifiants inexistants et accès interdits
- [ ] Aucun lien de menu vers une page inexistante
- [ ] Messages flash sur toutes les actions
- [ ] Sorties échappées dans toutes les vues
- [ ] Relecture croisée : chacun teste la partie de l'autre

---

# 6. Récapitulatif des routes

| A | B |
|---|---|
| `GET /` | `GET /gestion/dashboard` |
| `GET, POST /inscription` | `GET, POST /gestion/categories` |
| `GET, POST /connexion` | `GET /gestion/categories/nouveau` |
| `POST /deconnexion` | `GET /gestion/categories/@id/modifier` |
| `GET /produits` | `POST /gestion/categories/@id` |
| `GET /produits/@id` | `POST /gestion/categories/@id/supprimer`, `/reactiver` |
| `GET /panier` | `GET, POST /gestion/produits` |
| `POST /panier/ajouter` | `GET /gestion/produits/nouveau` |
| `POST /panier/modifier` | `GET, POST /gestion/produits/@id` |
| `POST /panier/retirer` | `GET /gestion/produits/@id/modifier` |
| `POST /panier/vider` | `POST /gestion/produits/@id/supprimer`, `/reactiver` |
| `GET, POST /panier/valider` | `GET, POST /gestion/approvisionnements` |
| `GET /mes-commandes` | `GET /gestion/approvisionnements/nouveau` |
| `GET /mes-commandes/@id` | `GET /gestion/commandes` |
| `POST /mes-commandes/@id/annuler` | `GET /gestion/commandes/@id` |
| `GET, POST /mon-compte` | `POST /gestion/commandes/@id/statut` |
| `POST /mon-compte/mot-de-passe` | `GET /gestion/historique` |
| | `GET /admin/utilisateurs` |
| | `GET, POST /admin/utilisateurs/@id/role` |

Déclarer les paramètres sous la forme `@id:[0-9]+` pour que `/nouveau` ne soit pas pris pour un identifiant.

# Aesthetica

Application de vente de produits cosmétiques réalisée avec FlightPHP.

## Prérequis

- PHP 8.0 ou plus récent, avec les extensions PDO et SQLite (`pdo_sqlite`, `sqlite3`).
- Composer.
- SQLite en ligne de commande (`sqlite3`) pour initialiser la base et charger les données de test.

Sur Debian ou Ubuntu, les paquets nécessaires peuvent être installés ainsi :

```bash
sudo apt update
sudo apt install php php-sqlite3 composer sqlite3
```

## Installation

Depuis la racine du dépôt :

```bash
composer install
```

La configuration SQLite du projet utilise `sql/database.db` par défaut. Le fichier de configuration se trouve dans `app/config/config.php`.

## Initialiser la base et charger les données de test

Le script suivant crée une base neuve avec les tables, la vue et toutes les données de test :

```bash
./initialiser_base.sh
```

Par défaut, il initialise `sql/database.db`, le chemin utilisé par la configuration du projet. S’il existe déjà, le script s’arrête sans le modifier. Pour le recréer explicitement :

```bash
./initialiser_base.sh --replace
```

Il est aussi possible de créer une base à un autre emplacement :

```bash
./initialiser_base.sh /chemin/vers/aesthetica_test.db
```

Le script nécessite `sqlite3`. Il exécute `sql/script.sql` sur la nouvelle base, puis charge `sql/seed.sql`.

Le fichier `sql/seed.sql` insère des données dans toutes les tables du schéma : catégories, produits, prix, utilisateurs, statuts, commandes, lignes de commande, historique des statuts et mouvements de stock. Il peut être exécuté à nouveau sans dupliquer les données qu’il ajoute.

Les 14 produits du catalogue de test référencent les images présentes dans `public/uploads/produits/`. Les chemins enregistrés en base sont relatifs au dossier public, par exemple `uploads/produits/huile-argan.png`.

> `sql/script.sql` crée le schéma et ne doit être exécuté qu’une seule fois sur une base vierge. Sur une base déjà initialisée, exécutez seulement le fichier de données de test.

### Comptes de test

Tous les comptes utilisent le mot de passe `Testeur123!`.

| Rôle | Adresse e-mail |
|---|---|
| Administrateur | `admin.test@aesthetica.mg` |
| Gestionnaire | `gestionnaire.test@aesthetica.mg` |
| Client | `client.test@aesthetica.mg` |
| Client | `client2.test@aesthetica.mg` |

Ces identifiants sont réservés aux tests locaux. Ne les réutilisez pas en production.

## Lancer l’application

```bash
composer start
```

Ouvrez ensuite [http://localhost:8000](http://localhost:8000).

## Réinitialisation du mot de passe en local

Pour une base déjà créée avant cette mise à jour, appliquez la migration avec `php runway migrate`. Les nouvelles bases créées depuis `sql/script.sql` contiennent déjà les changements.

L'envoi d'e-mail est simulé : après une demande depuis « Mot de passe oublié ? », le lien apparaît dans `app/log/password-reset-mailbox.log`, un fichier local exclu de Git et situé hors du dossier public. Si le lien affiché est relatif, préfixez-le par `http://localhost:8000` pour le tester localement. Le lien expire après 60 minutes. Une adresse peut demander au maximum trois liens par heure. La réponse affichée reste la même que l'adresse corresponde à un compte ou non.

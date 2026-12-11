# Suivi d'avancement du binôme

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (nom, prénom) | Hanaa-slay |
| ETU 1 (numéro étudiant du membre 1) | ETU004273 |
| Membre 2 (nom, prénom) | ArsenohThierry |
| ETU 2 (numéro étudiant du membre 2) | ETU004031 |
| Contexte choisi (gargote, papeterie, autre) | E-commerce |
| Nom du projet | Aesthetica |
| Adresse du dépôt Git | https://github.com/Hanaa-slay/Aesthetica |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Organisation du binôme | Terminé | 07-12-2026 |
| 2 | Environnement installé | Terminé | 07-12-2026 |
| 3 | Premier « Hello » avec Flight | Terminé | 07-12-2026 |
| 4 | Cahier des charges lu et note de recherche commencée | Terminé | 07-12-2026 |
| 5 | Modèle de données et base SQLite | Terminé | 07-12-2026 |
| 6 | Première entité de bout en bout (clients) | Terminé | 07-12-2026 |
| 7 | Authentification et rôles | Terminé | 07-12-2026 |
| 8 | Maquettes et retours visuels | Terminé | 07-12-2026 |
| 9 | Jalon de fin de séance | Terminé | 07-12-2026 |
| 1 | Organisation du binôme | Terminé | 07/12/2026 |
| 2 | Environnement installé | Terminé | 07/12/2026 |
| 3 | Premier « Hello » avec Flight | Terminé | 07/12/2026 |
| 4 | Cahier des charges lu et note de recherche commencée | À faire | … |
| 5 | Modèle de données et base SQLite | Terminé | 07/12/2026 |
| 6 | Première entité de bout en bout (clients) | À faire | 08/12/2026 |
| 7 | Authentification et rôles | À faire | 08/12/2026 |
| 8 | Maquettes et retours visuels | À faire | 08/12/2026 |
| 9 | Jalon de fin de séance | À faire | 11/12/2026 |

---

## Étape 1 : Organisation du binôme

- [ok] Contexte et nom du projet choisis
- [ok] Dépôt Git partagé créé, les deux membres y ont accès
- [ok] `.gitignore` en place (au minimum `vendor/`)
- [ok] Règles de travail écrites (branches, messages de commit)

**Répartition du travail pour cette étape :** 
-  ETU1 : 
    - Contexte et nom de projet
-  ETU2 : 
    - Initialisation du repo git
    - ajout du skeleton flight
    - mise en place du gitignore 
    

**Difficultés rencontrées :** 
- Trouver le contexte 
- Conception: comment gerer les paiements : paiemnts factices
- non respect de la maniere d'ecrire des branches et commits 

---

## Étape 2 : Environnement

- [ok] PHP installé (version : 8.3.6 et 8.5.4)
- [ok] Composer installé (version : 2.7.8 et 2.9.5)
- [ok] Extension `pdo_sqlite` présente (vérifiée avec `php -m`)
- [ok] Environnement identique ou comparable chez les deux membres

**Difficultés rencontrées et solutions trouvées :** 

- Problemes de dependances (flight)
    - Installation des dependances
- Mise en place des drivers sqlite php et flight 
    - Readme.md du skeleton et applications des changements

---

## Étape 3 : Premier « Hello » avec Flight

- [ok] FlightPHP installé
- [ok] Une première route répond dans le navigateur
- [ok] Choix de départ : squelette 
- [ok] Le rôle de chaque dossier ou fichier principal est compris

**Explication, en 3 lignes, du chemin parcouru par une requête (navigateur, route, réponse) :**

- route.php intercepte la requete , 
- route.php choisit le controlleur et methode associe et execute la methode
- le controlleur renvoie ensuite vers une page apres avoir execute la methode  

---

## Étape 4 : Cahier des charges et note de recherche

- [ok] Cahier des charges lu par les deux membres
- [ok] Rôles et droits de chaque rôle définis (tableau ci-dessous)
- [ok] Réponses aux pistes de recherche commencées

**Droits par rôle :**

| Action | Visiteur | Utilisateur | Gestionnaire | Administrateur |
|---|---|---|---|---|
| Visiter les produits | ok | ok | ok | ok |
| Commander | x | ok | ok | ok |
| Gestion des produits a vendre | x | x | ok | ok |
| Gestion des utilisateurs | x | x | x | ok |
| Acces au dashboard de l'entreprise | x | x | x | ok |

**Pistes de recherche traitées :**

| Piste | Réponse en 3 à 5 lignes | Source consultée |
|---|---|---|
| Que trouver dans un appli de e-commerce | Navigation fluide , achat rapide sans trop de complications , une page de vente de cosmetiques doit etre belle (presentable) et correspond aux profils ( specialement feminin) | shopify.com |
| Les fonctionnalites indispensables pour les managers | Suivi des commandes ( historiques, payements , ...), gerer les client ( utilisateurs), reapprovisionner | shopify.com |

---

## Étape 5 : Modèle de données et base SQLite

- [ok] Attributs, types, clés et contraintes définis pour chaque entité
- [ok] Schéma du modèle dessiné (image ou fichier ajouté au dépôt)
- [ok] Fichier `schema.sql` écrit
- [ok] Fichier `seed.sql` avec des données de démonstration
- [ok] Base SQLite créée à partir des scripts
- [ok] Connexion PDO fonctionnelle

**Entités retenues et choix importants (clés, contraintes, suppression logique ou non) :**
```
categorie (id, nom)
produit (id, nom, id_categorie, image_path)
prix_produit (id, id_produit, prix, date)
statut_commande (id, nom (check)) (commandé, en cours, annulé, livré)
commande (id, date, id_client)
commande_fille (id, id_produit, id_commande, qte, prix)
commande_status (id, id_commande, id_statut_commande, date (date misy heure))
user (id, nom, email, password, numero, role (check))
mouvement_stock (id, id_produit, date, type (check), quantite)
```
**Difficultés rencontrées :** 
- Conception au niveau des commandes :
    - Solution prise : Ce sont les admins qui acceptent les commandes en cours et les commandes apres confiramtions ne peuvent plus etre annules

---

## Étape 6 : Première entité de bout en bout (clients)

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Liste | [ok] | 08/12/2026 | ETU1 |
| Pagination | [ok] | 08/12/2026 | ETU1 |
| Détail | [ok] | 08/12/2026 | ETU1 |
| Page 404 pour un identifiant inexistant | [ok] | 11/12/2026 | ETU2 |
| Formulaire de création avec validation côté serveur | [ ] | ETU2 | 11/12/2026 |
| Modification | [ok] | 08/12/2026 | ETU2 |
| Suppression avec confirmation | [ok] | … | ETU2 |

**Choix techniques justifiés (organisation du code, gestion des erreurs, validation) :**

- Grouper les routes selon role 
- Creer un Model pour chaque table 
- Requetes base dans Models
- Controller ne fair que appeler les models , gestion des roles et retourner les vues , pas de logique 



---

## Étape 7 : Authentification et rôles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Inscription | [ok] | 08/12/2026 | ETU2 |
| Connexion avec mot de passe haché | [ok] | 08/12/2026 | ETU2 |
| Déconnexion | [ok] | 08/12/2206 | ETU2 |
| Protection des pages selon le rôle | [ok] | 08/12/2026 | ETU2 |
| Contrôle des droits sur chaque route | [ok] | 08/12/2026 | ETU2 |

**Test de sécurité réalisé (exemple : changer l'identifiant dans l'adresse) et résultat :**

- Injections sql : aucune vulnerabilite
- Pas encore de limite de tentative


---

## Étape 8 : Maquettes et retours visuels

- [ok] Croquis ou maquettes des écrans principaux ajoutés au dépôt
- [ok] Messages de succès et d'erreur présents
- [ ] État « liste vide » présent
- [ok] Indicateur de chargement ou retour après une action

**Décisions de design prises (couleurs, polices, composants) :** …
- Couleurs : Nature :  vert (#083726),orange (#C88D5E), tons clairs (#F9FAF6) et texte fonce (#1A1C1A).
- Police : Fraunces pour les titres, Inter pour le texte 
- Composants : cartes produits, filtres par catégorie, barre de recherche déroulante, boutons d'action, formulaires et notifications toast.

---

## Étape 9 : Jalon de fin de séance

- [ok] Dépôt Git propre, avec un historique de commits lisible
- [ok] `README` expliquant comment installer et lancer le projet
- [ok] Base SQLite créée par script
- [ok] Liste des clients affichée depuis la base

**Adresse du dernier commit : …**

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 07/12/2026 | 4h (19h-23h) | Etape 1-4 | Etape 5-8 | Conflits Git |
| 08/12/2026 | 7h (07h-9h)(19h-00h) | Etape 5-8 | Etape 9 | Conflits Git, pas de connexion internet |
| 08/12/2026 | 7h (07h-9h)(19h-00h) | Etape 1-6 | Etape 7-9 | On a du recommencer le projet a cause de beaucoup d inconveniences |
| 09/12/2026 | 3h (08h-11h) | Debut de partie 1 | Partie 2 | On a du recommencer le projet a cause de beaucoup d inconveniences |
| 11/12/2026 | 2h (08h-10h) | Corrections minimales | Etape 9 |  |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 | Partie client |
| Membre 2 | Partie Administrateur |

---

## Bilan du binôme

**Points réussis :** Creation du cahier des charges rapides 


**Difficultés principales du projet :** Conflits de collaborations

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** Appeler la base avec flight 
gerer les routes , (groupes ) les roles ( middlewares )

**Points à reprendre avec l'enseignant :** Ajax , encore assez complique a comprendre , on a du utiliser l'IA 

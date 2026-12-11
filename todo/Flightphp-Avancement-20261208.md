# Suivi d'avancement du binôme : niveau 2 

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (nom, prénom) | Hanaa-slay |
| ETU 1 (numéro étudiant du membre 1) | ETU004273 |
| Membre 2 (nom, prénom) | ArsenohThierry |
| ETU 2 (numéro étudiant du membre 2) | ETU004031 |
| Contexte choisi (gargote, papeterie, autre) | E-Commerce |
| Nom du projet | Aesthetica |
| Adresse du dépôt Git | https://github.com/Hanaa-slay/Aesthetica |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 1 validé

- [ok] Inscription, connexion et déconnexion fonctionnent (mot de passe haché)
- [ok] Les rôles et la protection des routes fonctionnent
- [ok] Les clients : liste, détail, création, modification et suppression avec confirmation
- [ok] La base SQLite se recrée à partir de `schema.sql` et `seed.sql`
- [ok] Le `README` permet de lancer le projet

**Points du niveau 1 encore fragiles à corriger avant de continuer :** 
- Nb de tentatives login, 
- Interface avec des bugs graphiques


---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Produits et catégories | Terminé | 08/12/2026 |
| 2 | Commandes et lignes de commande | Terminé | 09/12/2026 |
| 3 | Tri, recherche et filtres | Terminé | 09/12/2026 |
| 4 | Formulaires complets | À faire | … |
| 5 | Suppression logique et suppression définitive | Terminé | 11/12/2026 |
| 6 | Tableau de bord | Terminé | 11/12/2026 |
| 7 | Profil et paramètres | Terminé | 11/12/2026 |
| 8 | Navigation et retours à l'utilisateur | Terminé | 11/12/2026 |
| 9 | Design finalisé | À faire | … |
| 10 | Jalon final et démonstration | À faire | … |

---

## Étape 1 : Produits et catégories

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Category` et `Product` ajoutées au schéma | [ok] | ETU2 | 08/12/2026 |
| Liste des produits avec leur catégorie | [ok] | ETU2 | 08/12/2026 |
| Détail d'un produit | [ok] | ETU1 | 08/12/2026 |
| Création et modification d'un produit (prix, stock, catégorie) | [ok] | ETU2 | 08/12/2026 |
| Droits : lecture pour l'utilisateur, écriture pour le gestionnaire | [ok] | ETU2 | 08/12/2026 |

**Choix de modélisation justifiés (clés étrangères, contraintes sur le prix et le stock) :**

categorie (id, nom)
produit (id, nom, id_categorie, image_path)
prix_produit (id, id_produit, prix, date)
statut_commande (id, nom (check)) (commandé, en cours, annulé, livré)
commande (id, date, id_client)
commande_fille (id, id_produit, id_commande, qte, prix)
commande_status (id, id_commande, id_statut_commande, date (date misy heure))
mouvement_stock (id, id_produit, date, type (check), quantite)

---

## Étape 2 : Commandes et lignes de commande

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Order` et `OrderLine` ajoutées au schéma | [ok] | 08-12-2026 | ETU1 |
| Création d'une commande avec plusieurs lignes | [ok] | 08-12-2026 | ETU1 |
| Prix unitaire copié dans la ligne (`unit_price`) | [ok] | 08-12-2026 | ETU1 |
| Total de la commande recalculé à chaque modification des lignes | [ok] | 08-12-2026 | ETU1 |
| Statuts (draft, validated, delivered, cancelled) et changements de statut | [ok] | 08-12-2026 | ETU1 |
| Liste et détail d'une commande avec le client et les lignes | [ok] | 08-12-2026 | ETU1 |
| Un utilisateur ne modifie que ses propres commandes | [ok] | 08-12-2026 | ETU1 |
| Annulation d'une commande par le gestionnaire | [ok] | 09-12-2026 | ETU2 |

**Explication en 3 lignes : comment le total d'une commande est calculé et pourquoi le prix unitaire est copié :**

Le total d'une commande est calculé en sommant pu*qté de chaque produit du panier. Le prix unitaire est copié parce que le prix d'un produit peut changer dans le temps. On le mets donc dans une table d'historisation des prix, ainsi, le changement d'un prix n'affecte  pas les anciennes commandes.

**Test réalisé pour vérifier la règle des droits (exemple : un utilisateur ouvre la commande d'un autre) et résultat :**

L'utilisateur ne peut pas voir les pages des administrateurs 
Il ne voit que ses propres commandes 


---

## Étape 3 : Tri, recherche et filtres

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tri par colonne sur l'ensemble des données (côté serveur) | [] | 09/12/2026 | ETU1 et 2 |
| Recherche textuelle avec délai de déclenchement | [ok] | 09/12/2026 | ETU2 |
| Filtres (statut, date, catégorie) | [ok] | 09/12/2026 | ETU1 ET 2 |
| Paramètres de tri, de recherche et de filtre conservés dans l'adresse | [ok] | 09/12/2026 | ETU1 ET 2 |
| Message clair quand aucun résultat ne correspond | [ok] | 08/12/2026 | ETU1 et 2 |

**Explication en 3 lignes : chemin d'un filtre depuis la page jusqu'à la requête SQL :**

- Filtre envoye GET dans l'URL
- Le Controller concerne recupere les parametres GET puis appele le model
- Le model fais les requetes necessaires selon les parametres donnes

**Test avec un grand nombre de lignes (nombre utilisé, temps constaté) :** 

- test avec 10000 produits , recherche quasi-instantanee dans tous les pages necessitant prosuit

---

## Étape 4 : Formulaires complets

- [ok] Message d'erreur affiché près du champ concerné
- [partiel] Saisie conservée après une erreur
- [ ] Protection contre le double envoi (bouton désactivé ou jeton)
- [ok] Validation côté serveur au moins aussi stricte que côté client
- [ok] Règles de validation de chaque formulaire listées dans le tableau ci-dessous

| Formulaire | Règles de validation | Message d'erreur affiché |
|---|---|---|
| Authentification | email et mot de passe doit etre correct | Email ou mot de passe incorrect |
| Authentification | mot de passe > 6 | La longueur de mot de pass doit etre > 6 |
| Nouveau produit | quantite > 0  | la quantite/prix/stock doit etre > 0 |


---

## Étape 5 : Suppression logique et suppression définitive

- [ok] Champ `deleted_at` présent sur les produits concernés
- [ok] La suppression normale remplit `deleted_at` au lieu d'effacer la ligne
- [ok] Les listes et les recherches ignorent les produits supprimés
- [ ] Suppression définitive réservée à l'administrateur
- [ok] Règle appliquée aux données liées (blocage, cascade ou autre) documentée

**Règle choisie pour les données liées et justification :**

La suppression d'un produit renseigne `deleted_at` et le masque des listes et du catalogue. La ligne produit et ses relations restent en base afin de conserver l'historique des prix, des commandes et des mouvements de stock. Il n'existe pas actuellement de suppression physique réservée à l'administrateur.

---

## Étape 6 : Tableau de bord

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Commandes du jour | [ok] | 11/12/2026 | ETU2 |
| Chiffre d'affaires | [ok] | 11/12/2026 | ETU2 |
| Commandes en attente | [ok] | 11/12/2026 | ETU2 |
| Choix de la période | [ok] | 11/12/2026 | ETU2 |
| Graphique d'évolution adapté à la donnée | [ok] | 11/12/2026 | ETU2 |
| Totaux identiques à ceux des listes | [ok] | 11/12/2026 | ETU2 |

**Type de graphique choisi et justification :** …

- Histogrammme en barres verticale pour mieux representer sur le temps 

**Requête SQL principale du tableau de bord (à coller) :**

```sql
SELECT c.date,
       (SELECT s.nom
        FROM commande_statut cs
        JOIN statut_commande s ON s.id = cs.id_statut_commande
        WHERE cs.id_commande = c.id
        ORDER BY cs.date DESC, cs.id DESC
        LIMIT 1) AS statut,
       (SELECT COALESCE(SUM(f.qte * f.prix), 0)
        FROM commande_fille f
        WHERE f.id_commande = c.id) AS total,
       (SELECT COALESCE(SUM(f.qte), 0)
        FROM commande_fille f
        WHERE f.id_commande = c.id) AS nb_articles
FROM commande c
JOIN utilisateur u ON u.id = c.id_utilisateur
WHERE c.date >= :date_debut
  AND c.date <= :date_fin
ORDER BY c.date;
```

---

## Étape 7 : Profil et paramètres

- [ok] Modification du nom et de l'e-mail
- [ok] Changement de mot de passe avec saisie de l'ancien
- [ok] Aucun champ « rôle » accepté dans une requête de profil
- [ok] Test réalisé pour vérifier que le rôle ne peut pas être modifié depuis le profil

**Résultat du test :** …

---

## Étape 8 : Navigation et retours à l'utilisateur

- [ok] Fil d'Ariane sur les écrans de détail et de formulaire
- [ok] Retour arrière et rafraîchissement sans perte de contexte
- [ok] Message de succès et d'erreur après chaque action
- [] Indicateur de chargement ou retour visuel après une action
- [ok] État « liste vide » avec consigne
- [ok] Aucune trace technique affichée à l'utilisateur
- [ok] Messages accompagnés d'un texte ou d'une icône, pas seulement de la couleur

**Écrans testés avec le bouton « retour » du navigateur et le rafraîchissement :** Tous les pages fonctionnent avec le retour navigateur

---

## Étape 9 : Design finalisé

- [ok] Charte d'une page (logo, couleur principale, couleur d'accent, ton des messages)
- [ok] Composants cohérents (trois niveaux de boutons au maximum, champs et tableaux homogènes)
- [ ] Contraste du texte vérifié avec un outil (valeur mesurée : …)
- [client_seulement] Affichage correct sur téléphone
- [ok] Parcours « prendre une commande » testé auprès d'au moins une personne extérieure au binôme

**Remarques de la personne qui a testé et corrections apportées :**

Il a apprecie ! , 
sauf les textes des ia pour donner beaucup de contextes ( on a enleve )

---

## Étape 10 : Jalon final et démonstration

- [ok] Dépôt Git propre, avec un historique de commits lisible
- [ok] `README` à jour (installation, lancement, comptes de démonstration)
- [ok] `schema.sql` et `seed.sql` à jour
- [ok] Maquettes et charte ajoutées au dépôt
- [] Note de recherche complète, sources incluses

**Scénario de démonstration réalisé sans erreur :**

- [ok] S'inscrire, puis se connecter
- [ok] Créer un client avec une erreur volontaire dans le formulaire, puis la corriger
- [ok] Créer une commande de deux lignes pour ce client
- [ok] Filtrer et trier la liste des commandes, puis ouvrir le détail de l'une d'elles
- [ok] Tenter une action interdite avec un compte utilisateur et obtenir un refus clair
- [ok] Supprimer un élément avec confirmation et vérifier le comportement des données liées
- [ok] Consulter le tableau de bord et vérifier la cohérence des totaux avec les listes
- [ok] Changer son mot de passe en saisissant l'ancien

**Adresse du dernier commit : …**

fb128e879d0b13068863b00641c4c6fb94aefc71

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| 6 - Tableau de bord | OpenCode (agent IA, Big Pickle) | Rendre le tableau de bord fonctionnel : commandes du jour, CA, commandes en attente, choix de période, graphique d’évolution et totaux cohérents avec la liste des commandes. | `composer check` OK (83 tests, 306 assertions, PHPStan niveau 8) ; rebuild Tailwind ; smoke tests HTTP/SQLite sur plusieurs périodes (mois, jour, plage personnalisée, tout, période vide). | Ajout d’agrégats dans `CommandeModel` en réutilisant les mêmes filtres que `searchForGestion()` ; dashboard branché sur données réelles avec graphique SVG inline local (jour/mois, zéros inclus, CA hors annulées) ; correction d’un écart préexistant vue/test 404 pour rétablir la suite de tests. |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

En lui demandant d'implementer l'interface des mouvements de stock : il l'a mis en petit bouton au lieu d'un bouton de navigation et ca a masque une interface importantte 

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

- jeton csrf : utilisation , et pourquoi 
- importance des securisations de l'application 



---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 09/12/2026 | 4h | 09/12/2026 | Etape 1-3 |  |
| 09/12/2026 | 4h | 09/12/2026 | Etape 4-7 |  |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | Page CLients complet (liste, fiche ,commandes , panier, profil ) |
| Membre 2 (ETU 2) | Pages Administrateurs : Produits, stock , dashboard ,  |

---

## Bilan du binôme

**Points réussis :** Mieux respect des normes -> moins de conflits pas comme au debut 

**Difficultés principales du projet :** Traiter des sujets qu on na pas encore vu demande trop de temps 

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** FIltres des roles 

**Points à reprendre avec l'enseignant :** 

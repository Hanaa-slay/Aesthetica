# Suivi d'avancement du binôme : niveau 3, partie 2 (confort et robustesse)

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (user git) | Hanaa-slay |
| ETU 1 (numéro étudiant du membre 1) | ETU004273 |
| Membre 2 (user git) | ArsenohThierry |
| ETU 2 (numéro étudiant du membre 2) | ETU004031 |
| Contexte choisi (gargote, papeterie, autre) | e-COMMERCE |
| Nom du projet | Aesthetica |
| Adresse du dépôt Git | https://github.com/Hanaa-slay/Aesthetica |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 3, partie 1 validée

- [ok] Mot de passe oublié fonctionnel (jeton expirant et à usage unique)
- [ok] Vérification de l'adresse e-mail fonctionnelle
- [ok] Journal des actions sensibles consultable par l'administrateur
- [ ] Historique des changements de statut visible dans le détail d'une commande
- [ ] Les tests de sécurité de la partie 1 sont réussis

**Points de la partie 1 encore fragiles à corriger avant de continuer :** …

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Corbeille et restauration | À faire | … |
| 2 | Alertes du tableau de bord | Terminé | 11/12/2026 |
| 3 | Préférences de l'utilisateur | À faire | … |
| 4 | Gestion de la perte de connexion | À faire | … |
| 5 | Contrôle qualité final | À faire | … |
| 6 | Jalon final du niveau 3 et démonstration | À faire | … |

---

## Étape 1 : Corbeille et restauration

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Écran de la corbeille (éléments dont `deleted_at` est rempli) | [ ] | … | … |
| Restauration d'un élément | [ ] | … | … |
| Suppression définitive depuis la corbeille, réservée à l'administrateur | [ ] | … | … |
| Restauration et suppression définitive écrites dans le journal | [ ] | … | … |
| Règle appliquée aux données liées lors d'une restauration | [ ] | … | … |

**Règle retenue pour les données liées (exemple : restaurer un client restaure-t-il ses commandes ?) et justification :**

…

**Question à trancher et réponse du binôme : faut-il vider la corbeille automatiquement après un certain délai ? Pourquoi ?**

…

---

## Étape 2 : Alertes du tableau de bord

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Alerte de stock bas, avec un seuil défini | [x] | 11/12/2026 | Les deux (ETU004273, ETU004031) |
| Alerte de commandes en retard | [x] | 11/12/2026 | Les deux (ETU004273, ETU004031) |
| Alertes affichées avec un texte et une icône, pas la couleur seule | [x] | 11/12/2026 | Les deux (ETU004273, ETU004031) |
| Lien de chaque alerte vers la liste filtrée correspondante | [x] | 11/12/2026 | Les deux (ETU004273, ETU004031) |
| Calcul des alertes réalisé côté base de données | [x] | 11/12/2026 | Les deux (ETU004273, ETU004031) |

**Définitions retenues :**

- Seuil de stock bas (valeur fixe ou propre à chaque produit) : **propre à chaque produit**, via `produit.stock_alerte` (valeur entière enregistrée sur la fiche produit). Une alerte est levée quand le stock courant est **inférieur ou égal** à ce seuil. Le stock courant est calculé en base à partir de `mouvement_stock` : somme des entrées moins somme des sorties. Seuls les produits non supprimés et actifs sont surveillés.
- Critère d'une commande en retard : la commande n'est ni livrée ni annulée, son **dernier statut** (le plus récent dans `commande_statut`) est `commandé` ou `en cours`, et sa date est **antérieure de plus de 48 heures** (`CommandeModel::RETARD_HEURES = 48`). Le calcul est fait en SQL, avec la même sous-requête « dernier statut » que la liste des commandes.

**Requête SQL de l'alerte de stock bas (à coller) :**

```sql
SELECT p.id,
       p.nom,
       p.image_path,
       p.stock_alerte,
       COALESCE((
           SELECT SUM(CASE WHEN m.type = 'entree' THEN m.quantite ELSE -m.quantite END)
           FROM mouvement_stock m
           WHERE m.id_produit = p.id
       ), 0) AS stock
FROM produit p
WHERE p.deleted_at IS NULL
  AND p.actif = 1
  AND COALESCE((
          SELECT SUM(CASE WHEN m.type = 'entree' THEN m.quantite ELSE -m.quantite END)
          FROM mouvement_stock m
          WHERE m.id_produit = p.id
      ), 0) <= p.stock_alerte
ORDER BY stock ASC, p.nom ASC;
```

**Liens des alertes :** stock bas → `gestion/stock?stock_faible=1` (case « stock faible » déjà présente dans le filtre de réapprovisionnement) ; commandes en retard → `gestion/commandes?retard=1` (case « En retard » ajoutée au filtre de la liste des commandes). Les deux listes affichent alors uniquement les éléments concernés et conservent les totaux filtrés.

---

## Étape 3 : Préférences de l'utilisateur

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table des préférences (par exemple `UserPreference`) ajoutée au schéma | [ ] | … | … |
| Choix de la langue (au moins deux langues pour les libellés principaux) | [ ] | … | … |
| Activation et désactivation des notifications | [ ] | … | … |
| Préférences enregistrées côté serveur | [ ] | … | … |
| Préférences retrouvées après déconnexion puis connexion depuis un autre navigateur | [ ] | … | … |

**Organisation retenue pour les textes traduits (fichiers de langue, tableau, autre) et justification :**

…

---

## Étape 4 : Gestion de la perte de connexion

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Message clair lorsqu'une requête échoue faute de réseau | [ ] | … | … |
| Saisie du formulaire conservée après l'échec | [ok] | 11/12/2026 | ETU1 ET 2 |
| Bouton pour réessayer | [ ] | … | … |
| Détection de l'état en ligne ou hors ligne | [ok] | 09/12/2026 | ETU 2 |
| Aucun doublon créé lorsque l'utilisateur réessaie | [ ] | … | … |

**Méthode du test (par exemple coupure du réseau dans les outils du navigateur) et résultat :**

…

**Explication en 3 lignes : pourquoi un nouvel essai peut créer un doublon et comment l'éviter :**

…

---

## Étape 5 : Contrôle qualité final

- [ ] Aucun secret (mot de passe, clé, identifiant de messagerie) dans le dépôt Git
- [ ] Droits vérifiés sur chaque route, y compris les nouvelles (corbeille, journal, préférences)
- [ ] Base SQLite recréée de zéro à partir des scripts, sans erreur
- [ ] Parcours principaux relus par le binôme sur téléphone et sur ordinateur
- [ ] Liste des fonctions non terminées, avec leur état, rédigée dans le `README`
- [ ] (Optionnel) Tests automatisés sur les parcours critiques

**Faiblesses connues du projet, expliquées honnêtement :** …

---

## Étape 6 : Jalon final du niveau 3 et démonstration

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [ ] `README` à jour (installation, lancement, comptes de démonstration)
- [ ] `schema.sql` et `seed.sql` à jour
- [ ] Note de recherche complète, sources incluses

**Scénario de démonstration du niveau 3 réalisé sans erreur :**

- [ ] Demander la réinitialisation d'un mot de passe et suivre le lien reçu
- [ ] Vérifier une adresse e-mail à l'inscription
- [ ] Changer le statut d'une commande et consulter son historique
- [ ] Supprimer un élément, le retrouver dans la corbeille, puis le restaurer
- [ ] Montrer une alerte de stock bas et suivre son lien vers la liste filtrée
- [ ] Changer la langue et vérifier qu'elle est conservée après reconnexion
- [ ] Consulter le journal en tant qu'administrateur et y retrouver les actions précédentes
- [ ] Simuler une perte de connexion pendant un envoi de formulaire

**Adresse du dernier commit : …**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| 2 - Alertes du tableau de bord | OpenCode (agent IA, Big Pickle) | Ajouter les alertes de stock bas et de commandes en retard sur le tableau de bord, avec texte + icône, liens vers les listes filtrées et calcul côté base de données. | `composer check` OK (107 tests, 414 assertions, PHPStan niveau 8) ; requêtes SQLite de contrôle ; smoke tests HTTP sur le dashboard et les filtres `stock_faible=1` / `retard=1` (états vide et avec données). | Seuil de stock bas basé sur `produit.stock_alerte` ; retard défini à 48 h sur le dernier statut ; agrégats ajoutés dans `Produit` et `CommandeModel` ; section « Alertes » dans le dashboard (aucune information portée par la couleur seule) ; filtre « En retard » ajouté à la liste des commandes. |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

…

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

…

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| … | … | … | … | … |

---

## Répartition du travail pour la partie 2

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | … |
| Membre 2 (ETU 2) | … |

---

## Bilan final du projet

**Points réussis :** …

**Difficultés principales du projet :** …

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** …

**Évolution de la façon de travailler avec l'IA entre le niveau 1 et le niveau 3 :** …

**Points à reprendre avec l'enseignant :** …

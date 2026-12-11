# Suivi d'avancement du binôme : niveau 3, partie 1 (sécurité du compte et traçabilité)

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

## Prérequis : niveau 2 validé

- [ok] Produits, commandes et lignes de commande fonctionnent, avec le total recalculé
- [ok] Tri, recherche et filtres fonctionnent côté serveur
- [ok] La suppression logique (`deleted_at`) fonctionne
- [ok] Le tableau de bord, le profil et les retours à l'utilisateur sont en place
- [ok] Le `README` et les scripts `schema.sql` et `seed.sql` sont à jour

**Points du niveau 2 encore fragiles à corriger avant de continuer :** Les recherches textuelle : directes 

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Mot de passe oublié | Terminé | 11-12-2026 |
| 2 | Vérification de l'adresse e-mail | Terminé | 11-12-2026 |
| 3 | Journal des actions sensibles | Terminé | 11-12-2026 |
| 4 | Historique des changements de statut des commandes | Terminé | 11-12-2026 |
| 5 | Tests de sécurité de la partie 1 | À faire | … |
| 6 | Jalon de la partie 1 | À faire |  |

---

## Étape 1 : Mot de passe oublié

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Page de demande de réinitialisation | [ok] | 11-12-2026 | ETU 1 |
| Jeton aléatoire stocké avec une date d'expiration | [ok] | 11-12-2026 | ETU 1 |
| Lien de réinitialisation envoyé (envoi réel ou simulé) | [ok] | 11-12-2026 | ETU 1 |
| Page de saisie du nouveau mot de passe | [ok] | 11-12-2026 | ETU 1 |
| Jeton à usage unique, invalidé après emploi | [ok] | 11-12-2026 | ETU 1 |
| Message identique que le compte existe ou non | [ok] | 11-12-2026 | ETU 1 |
| Limite du nombre de demandes par adresse ou par période | [ok] | 11-12-2026 | ETU 1 |

**Choix à justifier :**

- Durée de validité du jeton et raison de ce choix : 60 minutes, pour laisser le temps d'ouvrir le message tout en limitant la durée d'exploitation d'un lien intercepté.
- Jeton stocké en clair ou haché, avec la raison : haché dans la base ; seule la valeur aléatoire envoyée dans le lien permet de le retrouver.
- Envoi réel d'e-mail ou envoi simulé (fichier de log, outil de test) : envoi simulé dans `app/log/password-reset-mailbox.log`, hors du dossier public et ignoré par Git.

**Explication en 3 lignes : pourquoi le jeton doit expirer et ne servir qu'une fois :**

Un jeton qui expire réduit la durée pendant laquelle un lien intercepté peut être utilisé.\
Un jeton à usage unique empêche de réutiliser le même lien pour changer encore le mot de passe.\
Après une réinitialisation réussie, les autres liens encore actifs du compte sont aussi invalidés.

---

## Étape 2 : Vérification de l'adresse e-mail

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Champ de suivi de la vérification (par exemple `email_verified_at`) | [ok] | 11-12-2026 | ETU 1 |
| Lien de vérification envoyé à l'inscription | [ok] | 11-12-2026 | ETU 1 |
| Renvoi possible du lien | [ok] | 11-12-2026 | ETU 1 |
| Accès limité tant que l'adresse n'est pas vérifiée | [ok] | 11-12-2026 | ETU 1 |
| Changement d'adresse : nouvelle adresse vérifiée avant remplacement | [ok] | 11-12-2026 | ETU 1 |
| Ancienne adresse conservée jusqu'à la confirmation | [ok] | 11-12-2026 | ETU 1 |

**Règle retenue pour l'accès avant vérification (fonctions bloquées ou non) et justification :**

La boutique et le panier restent accessibles sans vérification. La validation de commande, l'historique des commandes et le profil demandent une adresse vérifiée. Les comptes déjà présents lors de la migration sont considérés vérifiés afin de préserver les comptes de démonstration. Les liens expirent après 60 minutes, sont à usage unique et les demandes sont limitées à trois par adresse et par heure.

---

## Étape 3 : Journal des actions sensibles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table `AuditLog` ajoutée au schéma | [ok] | 11-12-2026 | ETU 1 |
| Connexions échouées enregistrées | [ok] | 11-12-2026 | ETU 1 |
| Suppressions (logiques et définitives) enregistrées | [ ] | … | … |
| Changements de rôle enregistrés | [ok] | 11-12-2026 | ETU 1 |
| Écran `/admin/journal` réservé à l'administrateur | [ok] | 11-12-2026 | ETU 1 |
| Liste paginée avec filtre par action, utilisateur et date | [ok] | 11-12-2026 | ETU 1 |
| Aucune donnée sensible écrite dans le journal (mots de passe, jetons) | [ok] | 11-12-2026 | ETU 1 |

La suppression logique de produit est enregistrée. Le projet ne propose pas encore d'opération de suppression définitive ; l'action correspondante est prévue dans le journal mais ne peut pas être déclenchée avant l'ajout de cette opération.

**Liste des actions journalisées et justification de chacune :**

| Action | Raison de la journaliser |
|---|---|
| `auth.login_failed` | Repérer les tentatives de connexion échouées sans conserver l'adresse saisie ni le mot de passe. |
| `product.soft_deleted` | Tracer le retrait logique d'un produit du catalogue. |
| `product.permanently_deleted` | Réserver la traçabilité aux futures suppressions définitives, sans ajouter cette fonction au parcours actuel. |
| `user.role_changed` | Identifier qui a modifié le rôle et conserver les anciens et nouveaux rôles. |

---

## Étape 4 : Historique des changements de statut des commandes

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table d'historique (commande, ancien statut, nouveau statut, utilisateur, date) | [ok] | 11-12-2026 | ETU 1 |
| Enregistrement automatique à chaque changement de statut | [ok] | 11-12-2026 | ETU 1 |
| Affichage chronologique dans le détail d'une commande | [ok] | 11-12-2026 | ETU 1 |
| Transitions de statut autorisées définies et contrôlées côté serveur | [ok] | 11-12-2026 | ETU 1 |

**Transitions autorisées (à compléter) :**

| Statut de départ | Statuts possibles ensuite | Rôle autorisé |
|---|---|---|
| commandé | en cours | Gestionnaire ou administrateur |
| commandé | annulé | Client propriétaire, gestionnaire ou administrateur |
| en cours | livré | Gestionnaire ou administrateur |
| en cours | annulé | Gestionnaire ou administrateur |

La première entrée conserve l'ancien statut à `NULL` (création de la commande). Pour les entrées antérieures à l'ajout de la colonne, l'ancien statut est déduit de l'événement précédent dans l'historique.

---

## Étape 5 : Tests de sécurité de la partie 1

| Test | Résultat attendu | Résultat constaté |
|---|---|---|
| Jeton de réinitialisation expiré | Refusé avec un message clair | PHPUnit : jeton rejeté (réussi). À l'ouverture du lien, la page demande un nouveau lien sans préciser explicitement qu'il est expiré. |
| Jeton de réinitialisation déjà utilisé | Refusé | PHPUnit : après consommation, le jeton n'est plus valide et ne peut pas être consommé une seconde fois (réussi). |
| Demande de réinitialisation pour une adresse inconnue | Même message que pour une adresse connue | Le contrôleur utilise le même message générique. Test PHPUnit à corriger : échec sur une attente obsolète concernant `Session::delete`. |
| Plusieurs demandes rapprochées | Limite appliquée | La limite est de trois demandes par adresse et par heure. Test PHPUnit à corriger : échec sur une attente obsolète concernant `Session::delete`. |
| Accès au journal avec un compte non administrateur | Refus (403) | Le middleware prévoit une réponse 403 pour tout rôle autre qu'administrateur; essai HTTP à effectuer pour confirmer. |
| Changement de statut non autorisé par un utilisateur | Refus | PHPUnit : un client ne peut pas modifier la commande d'un autre; la méthode refuse et l'historique reste inchangé (réussi). |

**Autres tests réalisés :** 

---

## Étape 6 : Jalon de la partie 1

- [ok] Dépôt Git propre, avec un historique de commits lisible
- [ok] `README` à jour (installation, lancement, comptes de démonstration, méthode d'envoi des e-mails)
- [ok] `schema.sql` et `seed.sql` à jour
- [ok] Les trois fonctions (mot de passe oublié, vérification de l'e-mail, journal) présentables en démonstration

**Adresse du dernier commit : …**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| Étape 1 | ChatGPT - Codex | Brainstorm sur le parcours mot de passe oublié, écrire le front conformémént a template du projet| PHPUnit (90 tests, 338 assertions), PHPStan ciblé, initialisation SQLite du schéma et des seeds | Le premier essai a été relu et renforcé : consommation conditionnelle du jeton dans une transaction pour empêcher un double usage concurrent. |
| Étapes 2 et 3 | ChatGPT | Vérification d'e-mail, règles d'accès avant confirmation et journal d'actions sensibles | PHPUnit et PHPStan; revue des migrations, des routes et des champs journalisés | Les suppressions définitives restent non cochées car aucune opération de ce type n'existe encore dans l'application. |
| Étape 4 | ChatGPT-Codex | Compléter la transition et l'historique des statuts de commande | PHPUnit (modèle de commande), PHPStan ciblé, migration SQLite | L'ancien et le nouveau statut sont conservés; l'affichage reconstruit aussi l'ancien statut des événements existants. |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

Une première version ne conditionnait pas atomiquement la consommation du jeton ; la revue a révélé qu'une requête concurrente pouvait tenter de le réutiliser. Le test et la vérification du code ont conduit à ajouter une mise à jour conditionnelle dans la transaction.

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 11-12-2026 | Non chronométrée | Suppression logique, parcours de réinitialisation, migration, documentation et tests | Étapes 3 et 5 restent à réaliser |  |
| 11-12-2026 | Non chronométrée | Vérification d'e-mail et journalisation des connexions échouées, suppressions logiques et changements de rôle | Suppression définitive à connecter quand cette opération sera ajoutée; Étape 5 | PHPStan global ne peut pas ouvrir son port local dans cet environnement; un test préexistant de la page 404 échoue déjà sur son titre attendu. |
| 11-12-2026 | Non chronométrée | Historique complet des changements de statut, transitions autorisées et migration | Étape 5 et journalisation des suppressions définitives | |

---

## Répartition du travail pour la partie 1

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | étape 1-4  |
| Membre 2 (ETU 2) | étape 5-6 |

---

## Bilan de la partie 1

**Points réussis :** …

**Difficultés principales :** 
- Gestion de temps: on a eu du mal à gerer le peu de temps qu'il nous restait (la journée, since monsieur told us que c'est à rendre cet après-midi, et que on avait même pas encore terminé le niveau 2). Nous avons eu du mal à répartir les tâches et à terminer sans utiliser d'IA.
- Toujours dans le contexte du  temps: le travail s'accumulait très vite, so at  the end, on avait plus le temps de réfléchir à comment est ce qu'on allait traiter les tâches,on a du utiliser les AI pour finir à temps. Bien évidemment on est conscient que c'est pas oké et que c'est contradictoire au main objectif de ce tp.

**Notion de sécurité mieux comprise après cette partie, expliquée avec les mots du binôme :** 


**Points à reprendre avec l'enseignant :** 
Monsieur, enfaite, vu que dans les niveaux, il y a beaucoup de notions qu'on ne connaissait pas encore, et que le temps etait restraint, on avait pas le temps d'apprendre du coup, parce que notre priorité est toujours de finir mal

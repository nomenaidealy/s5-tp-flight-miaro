# Suivi d'avancement du binôme : niveau 2 

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (user git) | yvnathan  |
| ETU 1 (numéro étudiant du membre 1) | 3973 |
| Membre 2 (user git) | nomenaidealy |
| ETU 2 (numéro étudiant du membre 2) | 4074 |
| Contexte choisi (gargote, papeterie, autre) | veterinaire  |
| Nom du projet | Miaro |
| Adresse du dépôt Git | https://github.com/nomenaidealy/s5-tp-flight-miaro |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 1 validé

- [x] Inscription, connexion et déconnexion fonctionnent (mot de passe haché)
- [x] Les rôles et la protection des routes fonctionnent
- [x] Les clients : liste, détail, création, modification et suppression avec confirmation
- [x] La base SQLite se recrée à partir de `schema.sql` et `seed.sql`
- [x] Le `README` permet de lancer le projet

**Points du niveau 1 encore fragiles à corriger avant de continuer :** Tri (corrigé en étape 3)

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Produits et catégories | terminé | 08/12/26 |
| 2 | Commandes et lignes de commande | Terminé | 08/12/26 |
| 3 | Tri, recherche et filtres | Terminé | 08/12/26 |
| 4 | Formulaires complets | Terminé | 08/12/26 |
| 5 | Suppression logique et suppression définitive | Terminé | 08/12/26 |
| 6 | Tableau de bord | Terminé | 10/12/26 |
| 7 | Profil et paramètres | Terminé | 11/12/26 |
| 8 | Navigation et retours à l'utilisateur | Terminé | 11/12/26 |
| 9 | Design finalisé | Terminé | 11/12/26 |
| 10 | Jalon final et démonstration | Terminé | 11/12/26 |

---

## Étape 1 : Produits et catégories

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Category` et `Product` ajoutées au schéma | [x] | 07/12/26 | les deux |
| Liste des produits avec leur catégorie | [x] | 08/12/26 | ETU 2 |
| Détail d'un produit | [x] | 08/12/26 | ETU 2 |
| Création et modification d'un produit (prix, stock, catégorie) | [x] | 08/12/26 | ETU 1 |
| Droits : lecture pour l'utilisateur, écriture pour le gestionnaire | [x] | 08/12/26 | ETU 1 |

**Choix de modélisation justifiés (clés étrangères, contraintes sur le prix et le stock) :**
- **products.category_id** est NOT NULL avec une clé étrangère vers **categories** : un produit appartient toujours à une catégorie qui existe.
- **unit_price** est un INTEGER avec CHECK (>= 0), car l'ariary n'a pas de centimes. Les entiers évitent aussi les erreurs d'arrondi des REAL.
- Pas de colonne **stock** : la clinique ne facture que des actes et des services (consultations, vaccins, chirurgie, soins), qui ne se comptent pas en inventaire. Les ventes de croquettes ont été retirées des données.
- Un produit n'est jamais effacé : **is_active** le retire des formulaires et deleted_at des listes. Les factures qui y font référence restent donc valides.
- Le nom de la catégorie est obtenu par jointure (une seule requête).


---

## Étape 2 : Commandes et lignes de commande

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Order` et `OrderLine` ajoutées au schéma | [x] | 07/12/26 | les deux |
| Création d'une commande avec plusieurs lignes | [x] | 08/12/2026 | ETU 1 |
| Prix unitaire copié dans la ligne (`unit_price`) | [x] | 08/12/26 | ETU 1 |
| Total de la commande recalculé à chaque modification des lignes | [x] | 08/12/26 | ETU 1 |
| Statuts (draft, validated, delivered, cancelled) et changements de statut | [x] | 08/12/26 | ETU 2 |
| Liste et détail d'une commande avec le client et les lignes | [x] | 08/12/26 | ETU 2 |
| Un utilisateur ne modifie que ses propres commandes | [x]| 08/12/26  | ETU 1 |
| Annulation d'une commande par le gestionnaire | [x] |08/12/26 | ETU 2 |

**Explication en 3 lignes : comment le total d'une commande est calculé et pourquoi le prix unitaire est copié :**

 Le total d'un passage n'est pas stocké : la requête calcule SUM(quantity * unit_price) sur ses lignes à chaque affichage, il est donc recalculé dès qu'une ligne change. Le total affiché en JavaScript pendant la saisie n'est qu'une estimation. Le prix unitaire est copié du catalogue dans la ligne par la base au moment de l'ajout, et jamais lu depuis le formulaire. Un changement de tarif ne modifie donc pas les factures existantes.

**Test réalisé pour vérifier la règle des droits (exemple : un utilisateur ouvre la commande d'un autre) et résultat :**

Connecté en tant qu'utilisateur (Fanja, id 2), on ouvre /orders/18/edit, un passage créé par le vétérinaire : la réponse est une erreur 403. Un POST forgé sur la même adresse renvoie aussi 403, et le passage n'est pas modifié. Un POST forgé status=cancelled sur son propre passage renvoie 403 : l'annulation est réservée au gestionnaire.

les statuts de la fiche (draft, validated, delivered, cancelled) correspondent dans Miaro à open, done, paid et cancelled, mieux adaptés à une clinique.

---

## Étape 3 : Tri, recherche et filtres


| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tri par colonne sur l'ensemble des données (côté serveur) | [x] | 08/12/26 | ETU1 |
| Recherche textuelle avec délai de déclenchement | [x] | 08/12/26 | ETU 2 |
| Filtres (statut, date, catégorie) | [x] | 08/12/26 | les deux |
| Paramètres de tri, de recherche et de filtre conservés dans l'adresse | [x] |08/12/26| les deux |
| Message clair quand aucun résultat ne correspond | [x] | 08/12/26| les deux |

**Explication en 3 lignes : chemin d'un filtre depuis la page jusqu'à la requête SQL :**

- Le formulaire de filtres est envoyé en GET, donc les choix apparaissent dans l'adresse (`/orders?status=done&from=2026-11-01&sort=total&dir=desc`).
- Le contrôleur lit ces paramètres avec ListParams, qui ne garde que les valeurs autorisées (statut connu, date valide, colonne de tri dans une liste blanche).
- Le modèle ajoute une condition WHERE … = ? par filtre et passe les valeurs en paramètres préparés. Le tri et la pagination (ORDER BY, LIMIT, OFFSET) sont faits par SQLite sur toutes les lignes.

**Test avec un grand nombre de lignes (nombre utilisé, temps constaté) :** Essai avec 2000 propriétaires, 20000 passages, 60232 lignes en 0.3 s. (`composer db:bigseed`)

---

## Étape 4 : Formulaires complets

- [x] Message d'erreur affiché près du champ concerné
- [x] Saisie conservée après une erreur
- [x] Protection contre le double envoi (bouton désactivé ou jeton)
- [x] Validation côté serveur au moins aussi stricte que côté client
- [x] Règles de validation de chaque formulaire listées dans le tableau ci-dessous

| Formulaire | Règles de validation | Message d'erreur affiché |
|---|---|---|
| Inscription | nom requis ; e-mail valide et unique ; mot de passe ≥ 8 ; confirmation identique | « Le nom est obligatoire. », « Un compte existe déjà avec cette adresse. »… |
| Connexion | e-mail et mot de passe requis ; compte actif | « Adresse e-mail ou mot de passe incorrect. » |
| Propriétaire | nom requis ; téléphone malgache (0 ou +261) ; e-mail valide | « Numéro invalide (ex. 034 11 223 34…) » |
| Produit | nom 2 à 100 caractères ; catégorie existante ; prix entier ≥ 0 | « Choisissez une catégorie. », « Le prix doit être un nombre entier… » |
| Passage | propriétaire existant ; date non future ; 1 à 30 actes ; quantité 1 à 999 | « Ajoutez au moins un acte. », « Quantité entre 1 et 999. » |
| Comptes (admin) | rôle connu ; compte actif = rôle requis | « Rôle inconnu. », « Un compte actif doit avoir un rôle. » |

Double envoi : jeton à usage unique (`FormToken`) + bouton désactivé pendant l'envoi.

---

## Étape 5 : Suppression logique et suppression définitive

- [x] Champ `deleted_at` présent sur les entités concernées
- [x] La suppression normale remplit `deleted_at` au lieu d'effacer la ligne
- [x] Les listes et les recherches ignorent les lignes supprimées
- [x] Suppression définitive réservée à l'administrateur
- [x] Règle appliquée aux données liées (blocage, cascade ou autre) documentée

**Règle choisie pour les données liées et justification :**

Suppression logique sur les produits, les clients et les visites. Suppression définitive possible pour les produits et clients par l'administrateur, depuis la corbeille, mais seulement si aucune facture ne lui est adressée : la base garantit aussi cette protection (avec foreign_key). Quand un propriétaire est définitevement supprimé, ses animaux qui n'ont plus d'autre propriétaire ni de consultation sont aussi supprimés.

---

## Étape 6 : Tableau de bord

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Commandes du jour | [x] | 10/12/26 | les deux |
| Chiffre d'affaires | [x] | 10/12/26 | les deux |
| Commandes en attente | [x] | 10/12/26 | les deux |
| Choix de la période | [x] | 10/12/26 | ETU 2 |
| Graphique d'évolution adapté à la donnée | [x] | 10/12/26 | ETU 1 |
| Totaux identiques à ceux des listes | [x] | 10/12/26 | les deux |

**Type de graphique choisi et justification :** Diagramme en batons vertical et horizontal. Vertical pour le chiffre d'affaires par période (jour ou mois) et horizontal pour le CA par catégorie de services. Ce type de graphique met bien en évidence l'évolution nette sur les périodes et permet de distinguer à première vue les changements (augmentation ou diminution) rencontrés.

**Requête SQL principale du tableau de bord (à coller) :**

```sql
SELECT o.visit_date AS period,
       SUM(l.quantity * l.unit_price) AS amount
FROM orders o
JOIN order_lines l ON l.order_id = o.id
WHERE o.status = 'paid'
   AND o.visit_date BETWEEN ? AND ?
GROUP BY period;

SELECT  c.name AS category,
        COALESCE(SUM(l.quantity * lunit_price), 0) AS amount
FROM categories c
LEFT JOIN products p ON p.category_id = c.id
LEFT JOIN order_lines l ON l.product_id = p.id
    AND l.order_id IN (SELECT id FROM orders WHERE status = 'paid' AND visit_date BETWEEN ? AND ?)
GROUP BY c.id, c.name
ORDER BY amount DESC, c.name
```

---

## Étape 7 : Profil et paramètres

- [x] Modification du nom et de l'e-mail
- [x] Changement de mot de passe avec saisie de l'ancien
- [x] Aucun champ « rôle » accepté dans une requête de profil
- [x] Test réalisé pour vérifier que le rôle ne peut pas être modifié depuis le profil

**Résultat du test :** connecté en tant qu'utilisateur (Fanja), nous avons ajouté avec les outils du navigateur un champ `role=admin` au formulaire du profil. Le nom et l'e-mail sont enregistrés, mais le rôle reste « user » en base et `/admin/users` répond toujours 403 : le contrôleur ne lit que `name` et `email`, et la requête SQL ne contient pas la colonne `role`

---

## Étape 8 : Navigation et retours à l'utilisateur

- [x] Fil d'Ariane sur les écrans de détail et de formulaire
- [x] Retour arrière et rafraîchissement sans perte de contexte
- [x] Message de succès et d'erreur après chaque action
- [x] Indicateur de chargement ou retour visuel après une action
- [x] État « liste vide » avec consigne
- [x] Aucune trace technique affichée à l'utilisateur
- [x] Messages accompagnés d'un texte ou d'une icône, pas seulement de la couleur

**Écrans testés avec le bouton « retour » du navigateur et le rafraîchissement :** Listes des visites, propriétaires et catalogue, fiche détails visite, propriétaire et offre 

---

## Étape 9 : Design finalisé

- [ ] Charte d'une page (logo, couleur principale, couleur d'accent, ton des messages)
- [x] Composants cohérents (trois niveaux de boutons au maximum, champs et tableaux homogènes)
- [ ] Contraste du texte vérifié avec un outil (valeur mesurée : …)
- [ ] Affichage correct sur téléphone
- [ ] Parcours « prendre une commande » testé auprès d'au moins une personne extérieure au binôme

**Remarques de la personne qui a testé et corrections apportées :**

…

---

## Étape 10 : Jalon final et démonstration

- [x] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration)
- [x] `schema.sql` et `seed.sql` à jour
- [x] Maquettes et charte ajoutées au dépôt
- [] Note de recherche complète, sources incluses

**Scénario de démonstration réalisé sans erreur :**

- [x] S'inscrire, puis se connecter
- [x] Créer un client avec une erreur volontaire dans le formulaire, puis la corriger
- [x] Créer une commande de deux lignes pour ce client
- [x] Filtrer et trier la liste des commandes, puis ouvrir le détail de l'une d'elles
- [x] Tenter une action interdite avec un compte utilisateur et obtenir un refus clair
- [x] Supprimer un élément avec confirmation et vérifier le comportement des données liées
- [x] Consulter le tableau de bord et vérifier la cohérence des totaux avec les listes
- [x] Changer son mot de passe en saisissant l'ancien

**Adresse du dernier commit : …**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| 1 | Claude | Modèle et validation des produits | Tests PHPUnit, essais dans le navigateur | On a refusé de mettre la colonne `stock` au modèle (service non stockable) et retiré les produits "stockables" de notre catalogue |
| 2 | Claude | Modèle et formulaire pour les visites | Tests PHPUnit, essais des droits avec des requêtes forgées | Ajout de script JS pour ajouter dynamiquement les lignes |
| 3 | Claude | Tri ,filtres et pagination sur les listes + script de données volumineuses | Essais d'injection dans l'adresse, mesure des temps | Classe commune `Paginator` proposée et retenue pour éviter les codes répétitifs ; nombre par page ajouté |
| 4 | Claude | Jeton à usage unique, validation dans le navigateur | Double envoi sans JavaScript, champs modifiés avec F12 | `autocomplete="off"` ajouté sur les formulaires de création pour éviter des données en doublon mais avec des jetons différents provoqué par le bouton « retour » du navigateur |
| 5 | Claude | Corbeille de l'administrateur, règle de blocage | Purges refusées et autorisées testées | … |
| 8 | Claude Code | Refonte du design tout en respectant la charte et ne pas trop s'éloigner des maquettes, garder la cohérence pour l'affichage mobile | Vérification manuelle des rendus | Modifier le comportement des filtres côté mobile |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

Le formulaire produit proposé utilisait un filtre Twig `|string` qui n'existe pas : la page a renvoyé une erreur 500. Nous l'avons repéré dans le navigateur grâce au message d'erreur Tracy et corrigé avec la concaténation `~ ''`

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

Le jeton CSRF ne protège pas du double envoi : il prouve seulement que la requête vient de notre site, et il reste le même pendant toute la session. Contre le double envoi, on a implémenté un jeton différent à chaque formulaire, utilisable une seule fois

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 08/12/26 | 1h30 | Étapes 1 et 2 : catalogue, passages et lignes | Étapes 3 à 10 | Choix du stock ; erreurs 500 sur les refus 403 |
| 08/12/26 | 1h30 | Étapes 3 et 4 : tri, filtres, pagination, formulaires | Étapes 5 à 10 | Conflit de fusion poussé par erreur |
| 08/12/26 | 1h | Étape 5 : suppressions et corbeille | Étapes 6 à 10 | … |
| 10/12/26 | 45 min | Étape 6 : dashboard | Étapes 6 à 10 | … |
| 11/12/26 | 2 h | Étape 7-8 à 9  : Profil ,navigation  retour à l'utilisateur et Design finalisé| | |



---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | Base de données : DatabaseSetup, tests des contraintes (SchemaTest), seed.sql. Propriétaires : CustomerValidator, Csrf, Flash, formulaire de création et modification. Authentification : UserModel, Auth, connexion et déconnexion, administration des comptes. Catalogue et passages : ProductValidator, formulaire produit, OrderModel (lignes, totaux, statistiques), formulaire des passages avec lignes dynamiques et order-form.js. Recherche : ListParams, tri et filtres des passages, macro de tri, script de gros jeu de données. Tableau de bord : graphiques SVG. Sécurité : FormToken, pages d'erreur sans trace technique. Corbeille de l'administrateur. Design : charte, logo, correction des contrastes. |
| Membre 2 (ETU 2) | Base de données : schema.sql, schéma du modèle (Mermaid), composer db:reset, retrait de la démo « posts ». Propriétaires : CustomerModel (pagination, recherche, suppression logique), liste, fiche, page 404, suppression avec confirmation. Authentification : RegisterValidator, vues de connexion, inscription et 403, RegisterController, RoleMiddleware et protection des routes par rôle. Catalogue : ProductModel (recherche, suppression logique, corbeille), liste, fiche, routes et menu. Passages : OrderValidator, liste et fiche, statuts et annulation. Recherche : live-search.js, filtres du catalogue. Tableau de bord : contrôleur et vue. Profil : ProfileController. Fil d'Ariane.  |

---

## Bilan du binôme

**Points réussis :** Catalogue, suppression logique, tableau de bord avec graphiques, sécurité solide

**Difficultés principales du projet :** Cache twig en mode production

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** …

**Points à reprendre avec l'enseignant :** …

# Suivi d'avancement du binôme

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (nom, prénom) | yvnathan |
| ETU 1 (numéro étudiant du membre 1) | 3973 |
| Membre 2 (nom, prénom) | nomenaidealy |
| ETU 2 (numéro étudiant du membre 2) | 4074 |
| Contexte choisi (gargote, papeterie, autre) | veterinaire |
| Nom du projet | Miaro |
| Adresse du dépôt Git | https://github.com/nomenaidealy/s5-tp-flight-miaro |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Organisation du binôme | Terminé | 07/12/26 |
| 2 | Environnement installé | Terminé | 07/12/26 |
| 3 | Premier « Hello » avec Flight | Terminé | 07/12/26 |
| 4 | Cahier des charges lu et note de recherche commencée | Terminé | 07/12/26 |
| 5 | Modèle de données et base SQLite | Terminé | 07/12/26 |
| 6 | Première entité de bout en bout (clients) | Terminé | 08/12/26 |
| 7 | Authentification et rôles | Terminé | 08/12/26 |
| 8 | Maquettes et retours visuels | Terminé | 08/12/26 |
| 9 | Jalon de fin de séance | À faire | … |

---

## Étape 1 : Organisation du binôme

- [X] Contexte et nom du projet choisis
- [X] Dépôt Git partagé créé, les deux membres y ont accès
- [X] `.gitignore` en place (au minimum `vendor/`)
- [X] Règles de travail écrites (branches, messages de commit)

**Répartition du travail pour cette étape :** ETU2 s'est chargé de la création du repository et ETU 1 s'est chargé de l'initialisation du projet avec composer create-project (.gitignore créé automatiquement).

**Règles de travail :**
- Branche dev pour le développement
- Branche dev-`fonctionnalité` pour une fonctionnalité
- Messages de commit :
    - [feat] pour de nouvelles fonctionnalités
    - [fix] pour des corrections
    - [docs] pour la documentation
    - [chore] pour les fichiers de configuration

**Difficultés rencontrées :** Aucune

---

## Étape 2 : Environnement

- [x] PHP installé (version : 8.5.4)
- [x] Composer installé (version : 2.9.7)
- [x] Extension `pdo_sqlite` présente (vérifiée avec `php -m`)
- [x] Environnement identique ou comparable chez les deux membres

**Difficultés rencontrées et solutions trouvées :** Aucunes

---

## Étape 3 : Premier « Hello » avec Flight

- [x] FlightPHP installé
- [x] Une première route répond dans le navigateur
- [w] Choix de départ : ~~minimal~~ / squelette (barrer la mention inutile)
- [x] Le rôle de chaque dossier ou fichier principal est compris

**Explication, en 3 lignes, du chemin parcouru par une requête (navigateur, route, réponse) :**


- Requête : le navigateur envoie un GET / au serveur PHP, qui redirige  vers public/index.php.

- index.php charge la config, Twig et les routes. Flight cherche la route qui correspond à la méthode et à l'URL, puis appelle le contrôleur (HomeController::index()). Aucune correspondance : page 404.

- Réponse : le contrôleur prépare les données, Twig génère le HTML à partir de home.twig, et Flight renvoie ce HTML au navigateur.
   
---

## Étape 4 : Cahier des charges et note de recherche

- [x] Cahier des charges lu par les deux membres
- [x] Rôles et droits de chaque rôle définis (tableau ci-dessous)
- [x] Réponses aux pistes de recherche commencées

**Droits par rôle :**

| Action | Visiteur | Utilisateur | Gestionnaire | Administrateur |
|---|---|---|---|---|
| voir l'accueil et les tarifs publics | oui | oui | oui | oui |
| s'inscrire et se connecter| oui | | | |
| Modifier son profil et son mot de passe | Non | oui | oui| oui|
| Lister, voir, créer et modifier propriétaires et animaux | Non | oui | oui | Non |
| Supprimer un propriétaire ou un animal | Non | Non | oui | Non |
| Créer un passage, ses consultations et ses lignes facturées |Non | oui | oui | Non |
| Saisir le diagnostic et le traitement | Non | Non|oui | Non |
| Changer le statut d'un passage (terminé, payé, annulé) | Non | oui | oui | Non |
| Gérer les catégories, les actes et les produits | Non | Non | oui | Non |
| Consulter le tableau de bord | Non | Non |oui | Non |
| Activer un compte, attribuer un rôle | Non | Non | Non | oui |
| Consulter le journal des actions (niveau 3) | Non | Non | oui | oui |

**Pistes de recherche traitées :**

| Piste | Réponse en 3 à 5 lignes | Source consultée |
|---|---|---|
| F1 — Authentification : comment stocker un mot de passe en sécurité ? Session ou jeton : quelle différence ? | On ne stocke jamais le mot de passe en dur et clair mais il faut hasher avec`password_hash()`et utiliser `password_verify()` pour l'authentification. Une session garde l'état côté serveur alors qu'un jeton porte lui-même les informations, signé, sans état côté serveur. |  |
| F2 - Autorisation : Authentification et autorisation : quelle différence ? et Où vérifier les droits ? | L'authentification sert à savoir qui tu es (e-mail et mot de passe), l'autorisation à savoir ce que tu as le droit de faire selon ton rôle . Les droits se vérifient côté backend, au niveau du routage, car masquer un bouton n'est pas fiable : on peut le contourner depuis le navigateur. La vérification se fait à chaque requête, avant l'action, via un filtre ou middleware FlightPHP. | | 
| F3 — Navigation : que désigne une route ? Comment traiter une adresse inexistante ? | Une route associe une méthode HTTP et un chemin (`GET /customers/@id`) au contrôleur qui répond. Si aucune route ne correspond, on renvoie le code 404 avec une page personnalisée (`notFound` dans Flight), sans données et avec lien de retour  | |
| F4 — Liste : pagination côté client ou côté serveur ? Comment trier et filtrer sans tout charger ? | Côté client, tout est chargé puis découpé dans le navigateur ; côté serveur, la base ne renvoie que la page demandée (`LIMIT`/`OFFSET`). Tri et filtres se font dans la requête SQL (`ORDER BY`, `WHERE`). Notre application procède côté serveur. | |
| F6 — Formulaire : où valider les données ? Comment éviter le double envoi ? | Toujours côté serveur, car la validation du navigateur peut être contournée. Double envoi : rediriger après chaque POST réussi (Post/Redirect/Get) et désactiver le bouton à l'envoi. | |
| F7 : Suppression : Suppression logique ou définitive ? et Que devient une donnée liée ? | Suppression logique : on ne efface pas la ligne, on remplit une date (deleted_at) pour la masquer, ce qui garde l'historique ; la suppression définitive l'efface pour toujours. Les données liées (animaux, factures) restent intactes et gardent leur référence, sinon les clés étrangères refuseraient la suppression ou casseraient l'historique. | |
| D1 : Piste | Persona : portrait fictif d'un utilisateur type (Fanja, secrétaire, 34 ans, enregistre 30 passages par jour sur un vieux PC). Parcours : suite d'étapes pour atteindre un but (accueillir un propriétaire, retrouver sa fiche, créer le passage) | |
| D2 : Structurer l'information | Menu : peu d'entrées, regroupées selon les tâches et adaptées au rôle. Tri par cartes : des utilisateurs classent des cartes (« vaccin », « facture »…) pour révéler leur façon de regrouper l'information. | | 
| D3 : Identité visuelle | Charte : couleurs et leurs rôles, police, tailles de texte, logo, ton des messages (voir la charte de ce plan). ||
| D4 : Mise en forme | Grille et largeur de contenu fixes, échelle d'espacement (4, 8, 16, 24, 32), hiérarchie typographique (28, 20, 16, 14). | |
| D5 : Couleur et accessibilité | Contraste minimal de 4,5:1 pour le texte (3:1 pour le texte large). Zone cliquable d'au moins 24 × 24 px (WCAG 2.2 AA) ; Miaro vise 44 px. | | 
| D6 : Composants cohérents | Design system : ensemble de composants réutilisables, avec leurs règles et leurs jetons (couleurs, espacements) ; ici, la planche « Charte et composants ». | |
| D7 : Retour visuel et états | États d'un composant : normal, survol, focus, désactivé, erreur, chargement ; pour une liste : vide, chargement, erreur. | |
| D8 : Prototyper et tester | Outils : Figma, Penpot, papier. Test à 5 utilisateurs : donner une tâche (« trouve la fiche de Rakoto »), observer sans aider, noter les blocages. | |
---

## Étape 5 : Modèle de données et base SQLite

- [x] Attributs, types, clés et contraintes définis pour chaque entité
- [x] Schéma du modèle dessiné (image ou fichier ajouté au dépôt)
- [x] Fichier `schema.sql` écrit
- [x] Fichier `seed.sql` avec des données de démonstration
- [x] Base SQLite créée à partir des scripts
- [x] Connexion PDO fonctionnelle

**Entités retenues et choix importants (clés, contraintes, suppression logique ou non) :**

**Entités retenues (9 tables) :** users, customers, animals, animal_owners, categories, products, orders, consultations, order_lines.

**Clés :**
- Chaque table a une clé primaire `id` (INTEGER), sauf `animal_owners` qui a une clé composée `(animal_id, customer_id)`.
- Les clés étrangères relient les tables entre elles (par exemple `orders.customer_id` vers `customers`), et `PRAGMA foreign_keys = ON` est activé à chaque connexion.

**Choix importants :**
- **Relation N à N animaux/propriétaires** : un animal peut avoir plusieurs propriétaires et inversement, d'où la table `animal_owners`. Un index partiel garantit un seul contact principal actuel par animal ; un ancien contact (`until` rempli) ne bloque pas un nouveau.
- **Facture et consultation séparées** : `orders` est le passage d'un propriétaire, `consultations` l'examen d'un animal. Un passage peut concerner plusieurs animaux, et une vente seule (croquettes) n'a pas de consultation.
- **Cohérence facture/consultation** : une ligne de facture ne peut pointer que vers une consultation de la même facture (clé étrangère composée `(consultation_id, order_id)`).
- **Prix copié** : `order_lines.unit_price` copie le prix du produit au moment de la vente, pour que les anciennes factures ne changent pas si le tarif évolue.
- **Montants en entiers** : les prix sont en Ariary, stockés en INTEGER, pour éviter les erreurs d'arrondi.
- **Suppression logique** : `customers`, `animals` et `products` ont une colonne `deleted_at`. On masque au lieu d'effacer, pour garder l'historique des factures. Les autres tables n'en ont pas besoin.

**Contraintes :**
- `CHECK` sur les valeurs autorisées : role (user, manager, admin), status (open, done, paid, cancelled), sex (M, F, ?), is_active et is_primary (0 ou 1).
- `CHECK` sur les nombres : quantity supérieure à 0, unit_price supérieur ou égal à 0, weight_kg supérieur à 0.
- Un compte actif doit avoir un rôle.
- Un animal n'est examiné qu'une seule fois par facture (`UNIQUE (order_id, animal_id)`).
- E-mail utilisateur et nom de catégorie uniques.

**Difficultés rencontrées :**
- SQLite ne vérifie pas les clés étrangères par défaut... Il faut faire `PRAGMA foreign_keys=ON;` avant chaque requête
- SQLite n'a pas de type de données DATE, du coup on utilise TEXT mais il faut respecter le format `AAAA-MM-JJ`

---

## Étape 6 : Première entité de bout en bout (clients)

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Liste | [x] | 08/12/26 | ETU 2 |
| Pagination | [x] | 08/12/26 | ETU 2 |
| Détail | [x] | 08/12/26 | ETU 2 |
| Page 404 pour un identifiant inexistant | [x] | 08/12/26 | ETU 2 |
| Formulaire de création avec validation côté serveur | [x] | 08/12/26 | ETU 1 |
| Modification | [x] | 08/12/26 | ETU 1 |
| Suppression avec confirmation | [x] | 08/12/26 | les deux |

**Choix techniques justifiés (organisation du code, gestion des erreurs, validation) :**

- **Organisation :** contrôleur (requête), modèle (SQL avec `SimplePdo`), validateur séparé et testé ; routes groupées sous `/customers`.
- **Liste :** pagination côté serveur (10 par page), recherche en requête préparée, tri limité à une liste blanche.
- **Validation côté serveur :** erreurs → statut 422, valeurs conservées ; téléphone `0` ou `+261` acceptés mais enregistrement en base unique avec `0`.
- **Erreurs :** page 404 personnalisée, jeton CSRF invalide → 400, aucun détail technique affiché.
- **Envois :** POST + jeton CSRF, puis redirection et message flash ; suppression logique après confirmation.

---

## Étape 7 : Authentification et rôles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Inscription | [x] | 08/12/26 | ETU 2 |
| Connexion avec mot de passe haché | [x] | 08/12/26 | ETU 1 |
| Déconnexion | [x] | 08/12/26 | ETU 1 |
| Protection des pages selon le rôle | [x] | 08/12/26 | ETU 2 |
| Contrôle des droits sur chaque route | [x] | 08/12/26 | ETU 2 |

**Test de sécurité réalisé (exemple : changer l'identifiant dans l'adresse) et résultat :**

- Mauvais mot de passe et adresse inconnue → même message, statut 401 (pas d'indice sur les comptes existants).
- `/login?next=//google.com` → reste sur Miaro (pas de redirection vers un autre site).
- Formulaire envoyé sans jeton CSRF ou avec un faux jeton → 400.
- Identifiant supprimé ou inexistant dans l'adresse (`/customers/25`, `/customers/9999`) → 404.
- Injection SQL dans le tri (`?sort=…;DROP TABLE`) ou la recherche (`?q=' OR 1=1 --`) → aucun effet, la table est intacte.
- Nom contenant `<script>` → affiché comme du texte, pas exécuté (échappement Twig).
- Visiteur qui tape `/customers` → redirigé vers la connexion.
- Secrétaire qui tape `/customers/3/delete` (GET ou POST) → 403, rien n'est supprimé.
- Administrateur qui ouvre `/customers` → 403.
- Compte désactivé pendant qu'il est connecté → déconnecté à la requête suivante.

---

## Étape 8 : Maquettes et retours visuels

- [x] Croquis ou maquettes des écrans principaux ajoutés au dépôt
- [x] Messages de succès et d'erreur présents
- [x] État « liste vide » présent
- [x] Indicateur de chargement ou retour après une action

**Décisions de design prises (couleurs, polices, composants) :** …

---

## Étape 9 : Jalon de fin de séance

- [x] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` expliquant comment installer et lancer le projet
- [x] Base SQLite créée par script
- [x] Liste des clients affichée depuis la base

**Adresse du dernier commit : …**

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 07/12/26 | 1h30 | Etape 1 à 3 | … | … |
| 07/12/26 | 2h | Etape 4 et 5 | … | … |
| 08/12/26 | 2h | Etape 6 et 7 | … | … |
| 08/12/26 | 1h30 | Etape 8 et 9 | … | … |


---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
 Membre 1 | Étapes 4 et 5 : base SQLite (`DatabaseSetup`, `schema.sql`, `seed.sql`, `reset.php`, `SchemaTest`). Étape 6 : `Csrf`, `Flash`, `CustomerValidator` et ses tests, `CustomerController` (création et modification), groupes de routes `/customers`. Étape 7 : `UserModel`, `Auth`, `AuthController`, tests de connexion. Étape 8 : charte graphique, maquettes Figma, `miaro.css`, `miaro.js` (retour après envoi), états vides. |
| Membre 2 | Étape 6 : `CustomerModel` (liste paginée, recherche, tri, suppression douce), fiche propriétaire, retrait des données de démo. Étape 7 : comptes administrateur (`AdminUserController`), middleware de rôles, tests de sécurité. Étape 8 : pistes de design D1 à D8, corrections d'interface (pagination, pages d'erreur). |

---

## Bilan du binôme

**Points réussis :** Base SQLite par script et tests automatisés, application sécurisée (jeton csrf, prepared statement, mots de passe hachés, contrôle role)

**Difficultés principales du projet :** CSP qui bloque attributs dans les pages

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** Redirection vers GET après le traitement d'un POST pour éviter les doubles envois, Middleware qui filtre l'accès avant le contrôleur

**Points à reprendre avec l'enseignant :** …

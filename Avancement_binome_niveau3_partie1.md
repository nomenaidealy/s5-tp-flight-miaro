# Suivi d'avancement du binôme : niveau 3, partie 1 (sécurité du compte et traçabilité)

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (user git) | yvnathan |
| ETU 1 (numéro étudiant du membre 1) | 3973 |
| Membre 2 (user git) | nomenaidealy |
| ETU 2 (numéro étudiant du membre 2) | 4074 |
| Contexte choisi (gargote, papeterie, autre) | veterinaire |
| Nom du projet | miaro |
| Adresse du dépôt Git | https://github.com/nomenaidealy/s5-tp-flight-miaro |
  |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 2 validé

- [x] Produits, commandes et lignes de commande fonctionnent, avec le total recalculé
- [x] Tri, recherche et filtres fonctionnent côté serveur
- [x] La suppression logique (`deleted_at`) fonctionne
- [x] Le tableau de bord, le profil et les retours à l'utilisateur sont en place
- [x] Le `README` et les scripts `schema.sql` et `seed.sql` sont à jour

**Points du niveau 2 encore fragiles à corriger avant de continuer :** …

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Mot de passe oublié | Terminé | 11/12/2026 |
| 2 | Vérification de l'adresse e-mail | Terminé | 11/12/2026 |
| 3 | Journal des actions sensibles | Terminé | 11/12/2026 |
| 4 | Historique des changements de statut des commandes | Terminé | 11/12/2026  |
| 5 | Tests de sécurité de la partie 126 | Termné | 11/12/2026 |
| 6 | Jalon de la partie 1 | Terminé | 11/12/20 |

---

## Étape 1 : Mot de passe oublié

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Page de demande de réinitialisation | [x] | 11/12/2026 | ETU 2 |
| Jeton aléatoire stocké avec une date d'expiration | [x] | 11/12/2026 | ETU 2 |
| Lien de réinitialisation envoyé (envoi réel ou simulé) | [x] | 11/12/2026 | ETU 2 |
| Page de saisie du nouveau mot de passe | [x] | 11/12/2026 | ETU 2 |
| Jeton à usage unique, invalidé après emploi | [x] | 11/12/2026 | ETU 2 |
| Message identique que le compte existe ou non | [x] | 11/12/2026 | ETU 2 |
| Limite du nombre de demandes par adresse ou par période | [x] | 11/12/2026 | ETU 2 |

**Choix à justifier :**

- Durée de validité du jeton et raison de ce choix : **30 minutes**. C'est assez pour recevoir et lire l'e-mail, et assez court pour limiter le risque si la boîte mail est compromise ou si le lien est intercepté.
- Jeton stocké en clair ou haché, avec la raison : **haché en SHA-256**. Le jeton fait 32 octets aléatoires (`random_bytes`) et seul son hachage est enregistré en base : si la base fuite, les jetons ne sont pas utilisables. SHA-256 suffit (pas besoin de `password_hash`), car le jeton est déjà long et aléatoire et ne peut pas être deviné par force brute.
- Envoi réel d'e-mail ou envoi simulé (fichier de log, outil de test) :  **envoi simulé**. La classe `Mailer` écrit l'e-mail dans `app/log/mail.log` (lecture : `tail -n 30 app/log/mail.log`). Il n'y a ni serveur SMTP ni identifiant dans le dépôt, et le contenu reste visible pour la démonstration. Le fichier n'est pas versionné (`app/log/` est dans `.gitignore`).

**Explication en 3 lignes : pourquoi le jeton doit expirer et ne servir qu'une fois :**

 lien donne accès au compte sans connaître le mot de passe : c'est l'équivalent d'une clé.
S'il ne périmait pas, un ancien e-mail oublié dans une boîte piratée ou transféré par erreur suffirait pour prendre le compte.
L'usage unique (colonne `used_at`, et toute nouvelle demande invalide les anciens jetons) empêche de réutiliser un lien déjà employé, par exemple s'il reste dans l'historique du navigateur.

---

## Étape 2 : Vérification de l'adresse e-mail

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Champ de suivi de la vérification (par exemple `email_verified_at`) | [x] | 11/12/2026 | ETU   1|
| Lien de vérification envoyé à l'inscription | [x] | 11/12/2026 | ETU 1 |
| Renvoi possible du lien | [x] | 11/12/2026 | ETU 1 |
| Accès limité tant que l'adresse n'est pas vérifiée | [x] | 11/12/2026 | ETU 1 |
| Changement d'adresse : nouvelle adresse vérifiée avant remplacement | [x] | 11/12/2026 | ETU 1 |
| Ancienne adresse conservée jusqu'à la confirmation | [x] | 11/12/2026 | ETU 1 |

**Règle retenue pour l'accès avant vérification (fonctions bloquées ou non) et justification :**

…

---

## Étape 3 : Journal des actions sensibles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table `AuditLog` ajoutée au schéma | [x] | 11/12/2026 | ETU 1 |
| Connexions échouées enregistrées | [x] | 11/12/2026 | ETU 1 |
| Suppressions (logiques et définitives) enregistrées | [x] | 11/12/2026 | ETU 1 |
| Changements de rôle enregistrés | [x] | 11/12/2026 | ETU 1 |
| Écran `/admin/journal` réservé à l'administrateur | [x] | 11/12/2026 | ETU 1 |
| Liste paginée avec filtre par action, utilisateur et date | [x] | 11/12/2026 | ETU 1 |
| Aucune donnée sensible écrite dans le journal (mots de passe, jetons) | [x] | 11/12/2026 | ETU 1 |

**Liste des actions journalisées et justification de chacune :**

| Action | Raison de la journaliser |
|---|---|
| `login.failed` (connexion échouée) | Repérer une attaque par essais de mots de passe ; l'adresse saisie et l'IP sont notées, jamais le mot de passe |
| `login.success` (connexion) | Savoir qui était connecté au moment d'un incident |
| `customer.delete`, `product.delete` (suppression logique) | Retrouver qui a retiré une fiche, même si elle reste restaurable |
| `trash.purge` (suppression définitive) | Action irréversible : il faut pouvoir dire qui l'a faite |
| `trash.restore` (restauration) | Expliquer la réapparition d'une fiche supprimée |
| `user.access` (rôle ou activation modifiés) | Un changement de droits est la cible principale d'une prise de contrôle ; on garde l'avant et l'après |
| `order.cancel` (passage annulé) | Une annulation modifie la facturation |
| `password.reset`, `password.change` | Détecter un changement de mot de passe que le titulaire n'a pas fait |
| `email.verify` (adresse vérifiée) | Tracer le changement de l'adresse qui sert à récupérer le compte |

---

## Étape 4 : Historique des changements de statut des commandes

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table d'historique (commande, ancien statut, nouveau statut, utilisateur, date) | [x] | 11/12/2026 | ETU 2 |
| Enregistrement automatique à chaque changement de statut | [x] | 11/12/2026 | ETU 2 |
| Affichage chronologique dans le détail d'une commande | [x] | 11/12/2026 | ETU 2 |
| Transitions de statut autorisées définies et contrôlées côté serveur | [x] | 11/12/2026| ETU 2 |

**Transitions autorisées (à compléter) :**


| Statut de départ | Statuts possibles ensuite | Rôle autorisé |
|---|---|---|
| creation | open (Brouillon) | tout utilisateur connecté (user ou gestionnaire) |
| open (Brouillon) | done (À régler), cancelled (Annulé) | done : auteur du passage ou gestionnaire ; cancelled : gestionnaire uniquement |
| done (À régler) | paid (Payé), cancelled (Annulé) | paid : auteur du passage ou gestionnaire ; cancelled : gestionnaire uniquement |
| paid (Payé) | aucun (statut final) | — |
| cancelled (Annulé) | aucun (statut final) | — |

---

## Étape 5 : Tests de sécurité de la partie 1


| Test | Résultat attendu | Résultat constaté |
|---|---|---|
| Jeton de réinitialisation expiré | Refusé avec un message clair | Conforme : après `UPDATE password_resets SET expires_at = '2000-01-01'`, le lien affiche « Ce lien n'est plus valide (expiré ou déjà utilisé). » avec un lien « Faire une nouvelle demande » |
| Jeton de réinitialisation déjà utilisé | Refusé | Conforme : après le changement du mot de passe, le même lien affiche « Ce lien n'est plus valide » (`used_at` rempli) |
| Demande de réinitialisation pour une adresse inconnue | Même message que pour une adresse connue | Conforme : `zzz@miaro.mg` affiche « Si un compte existe pour cette adresse, un lien vient d'être envoyé. », et aucun e-mail n'est ajouté à `mail.log` |
| Plusieurs demandes rapprochées | Limite appliquée | Conforme : sur 4 demandes de suite pour `veto@miaro.mg`, 3 e-mails seulement dans `mail.log` ; la 4ᵉ affiche le même message, sans envoi |
| Accès au journal avec un compte non administrateur | Refus (403) | Conforme : `/admin/journal` renvoie 403 pour `accueil@` (user) et `veto@` (gestionnaire) ; accessible avec `admin@` |
| Changement de statut non autorisé par un utilisateur | Refus | Conforme : POST forgé `status=cancelled` par un user donne 403, sans ligne d'historique ; POST sur le passage d'un autre auteur donne 403 ; transition interdite (payé vers validé) donne « Changement de statut impossible », sans ligne d'historique |

**Autres tests réalisés :** jeton modifié dans l'adresse, refusé (« Ce lien n'est plus valide ») ; formulaire envoyé sans jeton CSRF, refusé (400) ; mots de passe différents ou de moins de 8 caractères, erreur affichée et jeton non consommé ; en base, seul le hachage SHA-256 du jeton est stocké (valeur différente du lien).

---

## Étape 6 : Jalon de la partie 1

- [x] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration, méthode d'envoi des e-mails)
- [x] `schema.sql` et `seed.sql` à jour
- [x] Les trois fonctions (mot de passe oublié, vérification de l'e-mail, journal) présentables en démonstration

**Adresse du dernier commit : https://github.com/nomenaidealy/s5-tp-flight-miaro/commit/d724fb0a31b2aa9e96f8ed090f023ec729f8aa08**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| 2 | Claude | Diagnostic d'une erreur 500 sur `/register` (PHP 8.5, Dice) | Page rouvert après la correction | `Mailer` créé dans `services.php` au lieu d'une règle Dice |
| 5 | Claude | Liste des tests de sécurité et commandes pour les faire | Chaque test refait à la main | Résultats remplacés par ceux observés |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

Pour la vérification d'e-mail, Claude a proposé de laisser se connecter un compte non vérifié et de le bloquer par un middleware sur une page « Vérifiez votre adresse ». En relisant `AuthController`, on a vu qu'un nouveau compte ne peut de toute façon pas se connecter avant l'activation par l'administrateur : le middleware ne servait à rien. On a remplacé cette idée par un refus de connexion tant que l'adresse n'est pas vérifiée.

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 11/12/26 | 1h | Etape 1 à 5 | … | … |

---

## Répartition du travail pour la partie 1
| Membre | Principales contributions |
|---|---|
| Membre 1  | **Journal des actions sensibles** : table `audit_log`, `AuditLogModel`, service `AuditLog::record()` et ses tests ; journalisation des connexions (réussies et échouées), suppressions, purges et restaurations de la corbeille, changements de droits et de mot de passe ; écran « Journal » réservé à l'administrateur (`/admin/journal`). **Vérification de l'adresse e-mail à l'inscription** : modèle, écrans et routes de vérification, intégration au processus d'inscription (avec le `Mailer` partagé).
 **Corrections** : changement de mot de passe du profil, journalisation de `password.change` et `password.reset`, compatibilité PHP 8.5 du `Mailer`. **Tests de sécurité de l'étape 5.** |
| Membre 2  | **Envoi d'e-mails simulé** : classe `Mailer` (écriture dans `app/log/mail.log`), classe Mailer, test `MailerTest`. **Mot de passe oublié** : tables `password_resets` et `password_reset_requests`, `PasswordResetModel` (jeton aléatoire haché en SHA-256, validité 30 min, usage unique, limite de 3 demandes par adresse et 10 par IP par heure) et ses 6 tests, `PasswordResetController`, pages `forgot` et `reset`, lien « Mot de passe oublié ? » sur la connexion, message identique que le compte existe ou non. **Historique des statuts des passages** : table `order_status_history`, `OrderModel::setStatus()` transactionnel avec contrôle des transitions, `history()`, données de démonstration cohérentes et tests ; section « Historique » sur la fiche du passage ; appel à `AuditLog` pour `order.cancel`. Tests de sécurité de l'étape 5 et section « E-mails » du README. |

---

## Bilan de la partie 1

**Points réussis :** Audit logger, mot de passe oublié et vérification d'email

**Difficultés principales :** Heure SQLite UTC; erreur seulement en PHP 8.5

**Notion de sécurité mieux comprise après cette partie, expliquée avec les mots du binôme :** …

**Points à reprendre avec l'enseignant :** …

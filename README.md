# Miaro

Application web de gestion pour une **clinique vétérinaire**, réalisée en binôme dans le cadre du TP FlightPHP (S5, ITUniversity, décembre 2026).

*Miaro* signifie « protéger » en malgache.

L'application permettra de gérer les propriétaires d'animaux, les animaux et leur dossier médical, les passages à la clinique (consultations et facturation) ainsi que le catalogue des actes et des produits. Quatre rôles sont prévus : visiteur, utilisateur, gestionnaire et administrateur.

**Mot de passe unique sur tous les comptes de test : Miaro2026!**

---

## Prérequis

| Outil | Version utilisée par le binôme |
|---|---|
| PHP | 8.5.4 (8.2 minimum) |
| Composer | 2.9.7 |
| Extensions PHP | `json`, `pdo`, `pdo_sqlite` |
| Git | toute version récente |

Pour vérifier :

```bash
php -v
composer -V
php -m | grep pdo_sqlite
```
---

## Installation

```bash
git clone https://github.com/nomenaidealy/s5-tp-flight-miaro.git
cd s5-tp-flight-miaro
composer install
```

**Linux / macOS**
```bash
cp app/config/config_sample.php app/config/config.php
cp .env.example .env
```
---

### Base de données

```bash
pcomposer db:reset
```

Ce script crée `database.sqlite`, applique `database/schema.sql` puis charge les données de démonstration (`database/seed.sql`). Relancez-le pour repartir d'une base propre.

## Lancement

```bash
composer start
```

Puis ouvrir <http://localhost:8000>.

Si le port 8000 est déjà utilisé :

```bash
php -S localhost:8001 -t public
```

### Tests

```bash
composer test
```

---

## Organisation du code

| Chemin | Rôle |
|---|---|
| `public/index.php` | Point d'entrée unique : toutes les requêtes passent par ce fichier |
| `app/config/` | Démarrage de l'application (`bootstrap.php`), services (`services.php`), routes (`routes.php`) et configuration |
| `app/Controller/` | Contrôleurs : reçoivent la requête et choisissent la vue à afficher |
| `app/Model/` | Accès aux données |
| `app/Middleware/` | Traitements exécutés avant ou après une route (en-têtes de sécurité, puis contrôle des rôles) |
| `app/views/` | Gabarits Twig (`layout.twig` et les pages) |
| `app/Utils/` | Utilitaires du squelette (configuration, variables d'environnement, connexion à la base) |
| `app/cache/`, `app/log/` | Fichiers générés, non versionnés |
| `tests/` | Tests PHPUnit |
| `docs/` | Document de conception, plans de travail et maquettes |

---

## Documentation du projet

- [`Flightphp-Avancement-20260712.md`](Flightphp-Avancement-20260712.md) : fiche de suivi d'avancement du binôme
---

## Règles de travail

**Branches**
- `main` : version stable, qui démarre toujours.
- `dev` : branche d'intégration.
- `dev-<fonctionnalité>` : une branche par fonctionnalité (exemple : `dev-accueil`), fusionnée dans `dev` après relecture par l'autre membre.

**Messages de commit** : `[type] : description`

| Type | Usage |
|---|---|
| `[feat]` | Nouvelle fonctionnalité |
| `[fix]` | Correction |
| `[docs]` | Documentation, fiche d'avancement, README |
| `[chore]` | Configuration, dépendances, nettoyage |

Exemple : `[feat] : page d'accueil de la clinique`

---

## Binôme

| Membre | ETU |
|---|---|
| *RATEFINJANAHARY Yves Nathan* | 3973 |
| *NOMENA Anjara Idealy* | 4074 |
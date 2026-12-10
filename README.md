# EEMI Events

Fil rouge Symfony 7.4 LTS : plateforme d’événements (catalogue, inscriptions, espace organisateur, API REST manuelle).

## Prérequis

- PHP 8.4 avec extension **sodium** (requise par Lexik JWT / `lcobucci/jwt`)
- Composer
- PostgreSQL 18
- Symfony CLI (optionnel, pour `symfony serve`)

## Installation

```bash
composer install
cp .env.example .env
```

Créer `.env.local` (ignoré par git) et y mettre les secrets (`APP_SECRET`, `JWT_PASSPHRASE`, base) :

```dotenv
APP_ENV=dev
DATABASE_URL="postgresql://USER:PASSWORD@127.0.0.1:5432/eemi_events?serverVersion=18&charset=utf8"
```

```bash
php bin/console doctrine:database:create --if-not-exists
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console doctrine:fixtures:load --no-interaction
php bin/console doctrine:schema:validate
```

Lancer le serveur : `symfony serve` ou l’équivalent du cours.

## Comptes fixtures

Mot de passe commun : `password`

| Email | Rôle |
|---|---|
| `user@eemi-events.test` | `ROLE_USER` |
| `organizer@eemi-events.test` | `ROLE_ORGANIZER` (Symfony Live, Paris) |
| `organizer-b@eemi-events.test` | `ROLE_ORGANIZER` (UX Workshop, Lyon) |
| `admin@eemi-events.test` | `ROLE_ADMIN` |

Jeu de données : **20 événements** (meetups, brouillons, session 1 place, événement passé, 3 catégories / 3 lieux), identique à la branche `main` — utile pour pagination web, filtres API et tests manuels admin.

## Tests

En `test`, Symfony ignore `.env.local`. Créer `.env.test.local` avec le même `DATABASE_URL` (Doctrine ajoute le suffixe `_test`).

```bash
php bin/console doctrine:database:create --env=test --if-not-exists
php bin/console doctrine:migrations:migrate --env=test --no-interaction
php bin/phpunit
```

## API REST manuelle

### Authentification JWT

1. Copier les clés JWT (une fois) si `config/jwt/*.pem` n’existent pas :

```bash
php bin/console lexik:jwt:generate-keypair --skip-if-exists
```

2. Obtenir un token :

```bash
curl -s -X POST http://127.0.0.1:8000/api/login_check \
  -H "Content-Type: application/json" \
  -d '{"email":"user@eemi-events.test","password":"password"}'
```

3. Envoyer `Authorization: Bearer <token>` sur les routes API protégées (`POST` événements, `GET /api/me/registrations`, …).

Le site web (`/login`, formulaires) reste sur le firewall **session** ; les routes `^/api` sont **stateless** (JWT), comme sur la branche `main`.

### Endpoints

| Méthode | URL | Auth | Codes utiles |
|---|---|---|---|
| `POST` | `/api/login_check` | non | `200` + `{ "token": "..." }` |
| `GET` | `/api/events` | non | `200` — `{ items, total, page, perPage }` (publiés ; brouillons si `ROLE_ADMIN`) |
| `GET` | `/api/events?page=2&itemsPerPage=12` | non | pagination (défaut 12 / page, comme API Platform) |
| `GET` | `/api/events?limit=10` | non | **legacy** : tableau JSON plat (cours), événements à venir |
| `GET` | `/api/events?search=…&title=…&status=published&sortDate=asc&startsAt=2026-01-01&category=1&city=Paris&from=2026-01-01` | non | filtres avancés (`category` = id ou IRI) |
| `GET` | `/api/events/{id}` | non / JWT si brouillon (organisateur) | `404` si non autorisé |
| `POST` | `/api/events` | JWT `ROLE_ORGANIZER` | `201` brouillon / `403` / `422` |
| `PATCH` | `/api/events/{id}` | JWT `EVENT_EDIT` | `200` / `403` / `422` (pas de `published` via PATCH) |
| `POST` | `/api/events/{id}/publish` | JWT `EVENT_PUBLISH` | `200` / `403` / `422` |
| `POST` | `/api/events/{id}/register` | JWT | `201` + `RegistrationView`, `401`, `404`, `409`, `422` |
| `POST` | `/api/events/{id}/registrations` | JWT | alias (cours partie 8), même contrat que `/register` |
| `POST` | `/api/events/{id}/cancel` | JWT | `200`, `401`, `403`, `404`, `422` |
| `GET` | `/api/categories` | non | `200` — `id`, `name` |
| `GET` | `/api/categories/{id}` | non | `200` / `404` |
| `GET` | `/api/venues` | non | `200` — `id`, `name`, `city` |
| `GET` | `/api/venues/{id}` | non | `200` / `404` |
| `GET` | `/api/me/registrations` | JWT (`ROLE_USER`) | `200` — tableau `RegistrationView` / `401` |

Réponse `RegistrationView` : `id`, `status`, `eventId`, `eventTitle`, `startsAt` (inscription, annulation, liste « moi »).

### OpenAPI

- Fichier versionné : [`openapi.json`](openapi.json) (contrat REST manuel, OpenAPI 3.1).
- En local : [http://127.0.0.1:8000/openapi.json](http://127.0.0.1:8000/openapi.json) (route `app_openapi`).
- Importable dans Postman / Insomnia / Scalar. Pas de JSON-LD (contrairement à la branche `main` / API Platform).

### Groupes de sérialisation (API)

| Groupe | Usage |
|--------|--------|
| `event:list` | Champs liste : `id`, `title`, `startsAt`, `venue` |
| `event:detail` | Fiche / écriture réponse : description, dates, `status`, `category`, … |
| `category:read` | `id`, `name` |
| `venue:read` | `id`, `name`, `city` |

Les relations `organizer`, `registrations` ne sont **pas** exposées (`#[Ignore]` ou absence de groupe).

CORS : variable `CORS_ALLOW_ORIGIN` dans `.env` (localhost / 127.0.0.1 par défaut).

## Checklist partie 9

- [x] modèle Doctrine cohérent
- [x] migrations relues
- [x] fixtures utilisables (comptes + catalogue riche, aligné `main`)
- [x] catalogue événements
- [x] détail événement
- [x] recherche / filtre (ville, catégorie, date)
- [x] auth register / login / logout
- [x] rôles + voters
- [x] création / édition organisateur
- [x] inscription
- [x] annulation
- [x] règles métier hors controllers
- [x] validation serveur
- [x] CSRF sur actions web
- [x] tests critiques verts
- [x] README
- [x] endpoints REST manuels (liste, détail, inscription, annulation)
- [x] brouillons masqués côté web (404 sauf organisateur / admin)
- [x] `PublishEvent` / `CreateEvent`
- [x] contrat `openapi.json` + groupes de sérialisation

# EEMI Events

Fil rouge Symfony 7.4 LTS : plateforme d’événements (catalogue, inscriptions, espace organisateur, API REST manuelle).

## Prérequis

- PHP 8.4
- Composer
- PostgreSQL 18
- Symfony CLI (optionnel, pour `symfony serve`)

## Installation

```bash
composer install
```

Créer `.env.local` (ignoré par git) à partir de `.env` et renseigner la base :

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

## Tests

En `test`, Symfony ignore `.env.local`. Créer `.env.test.local` avec le même `DATABASE_URL` (Doctrine ajoute le suffixe `_test`).

```bash
php bin/console doctrine:database:create --env=test --if-not-exists
php bin/console doctrine:migrations:migrate --env=test --no-interaction
php bin/phpunit
```

## API (API Platform)

- Documentation interactive : `/api/`
- Export OpenAPI : `php bin/console api:openapi:export --output=openapi.json`
- JWT : `POST /api/login_check` avec `{"email":"...","password":"..."}` puis `Authorization: Bearer …`

Tests contractuels : `tests/Api/EventApiTest.php` (7 scénarios de l’exercice 07).

## Checklist partie 9

- [x] modèle Doctrine cohérent
- [x] migrations relues
- [x] fixtures utilisables (3 rôles + events)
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
- [x] endpoints REST manuels

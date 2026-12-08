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

## API REST manuelle

Auth **session** (même firewall que le site) : connectez-vous via `/login` avant les `POST`.

| Méthode | URL | Auth | Codes utiles |
|---|---|---|---|
| `GET` | `/api/events` | non | `200` — liste des publiés à venir |
| `GET` | `/api/events?limit=10&category=1&city=Paris&from=2026-01-01` | non | filtres alignés sur `/events` |
| `GET` | `/api/events/{id}` | non | `404` si brouillon ou inconnu |
| `POST` | `/api/events/{id}/registrations` | utilisateur | `201`, `401`, `404`, `409`, `422` |
| `POST` | `/api/events/{id}/cancel` | utilisateur | `200`, `401`, `403`, `404`, `422` |

Réponse `cancel` (type `RegistrationView`) : `id`, `status`, `eventId`, `eventTitle`, `startsAt`.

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
- [x] endpoints REST manuels (liste, détail, inscription, annulation)
- [x] liste organisateur (`/organizer/events`)
- [x] brouillons masqués côté web (404 sauf organisateur / admin)
- [x] `PublishEvent` / `CreateEvent`

# EEMI Events

Fil rouge Symfony 7.4 : catalogue d’événements (site Twig + **API Platform**).  
Le TP REST manuel Symfony (partie 8) est archivé dans `archive/symfony-tp8-rest/`.

## Prérequis

- PHP 8.4 (+ OpenSSL pour les clés JWT)
- Composer
- PostgreSQL 18
- Symfony CLI (optionnel)

## Installation

```bash
composer install
cp .env.example .env
```

Créer **`.env.local`** (non versionné) :

```dotenv
APP_SECRET="votre-secret"
DATABASE_URL="postgresql://USER:PASSWORD@127.0.0.1:5432/eemi_events?serverVersion=18&charset=utf8"
```

### JWT (API)

Les chemins sont dans `.env` (copié depuis `.env.example`). Mettre **`JWT_PASSPHRASE`** et **`APP_SECRET`** dans `.env.local` uniquement.

```bash
# Si les clés n’existent pas encore (voir aussi openssl manuel sur Windows) :
php bin/console lexik:jwt:generate-keypair --overwrite
```

- `config/jwt/public.pem` — peut être versionné
- `config/jwt/private.pem` — **ignoré par Git** (`.gitignore`)

### Base de données et fixtures

```bash
php bin/console doctrine:database:create --if-not-exists
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console doctrine:fixtures:load --no-interaction
php bin/console doctrine:schema:validate
```

Serveur : `symfony serve` ou `php -S 127.0.0.1:8000 -t public`

## Comptes fixtures

Mot de passe commun : `password`

| Email | Rôle |
|---|---|
| `user@eemi-events.test` | `ROLE_USER` |
| `organizer@eemi-events.test` | `ROLE_ORGANIZER` |
| `organizer-b@eemi-events.test` | `ROLE_ORGANIZER` |
| `admin@eemi-events.test` | `ROLE_ADMIN` |

## API (contrat)

| Ressource | Documentation |
|---|---|
| Interface Swagger | [http://127.0.0.1:8000/api/](http://127.0.0.1:8000/api/) |
| OpenAPI JSON | `/docs.jsonopenapi` |

Export fichier :

```bash
php bin/console api:openapi:export --output=openapi.json
# Outil limité à OpenAPI 3.0 :
php bin/console api:openapi:export --spec-version=3.0.0 --output=openapi-3.0.json
```

### Authentification

```bash
curl -s -X POST http://127.0.0.1:8000/api/login_check \
  -H "Content-Type: application/json" \
  -d "{\"email\": \"user@eemi-events.test\", \"password\": \"password\"}"
```

Puis `Authorization: Bearer <token>` sur les routes protégées.  
**401** : pas de token / token invalide. **403** : token valide, droit insuffisant.

### Routes principales

| Méthode | URL | Auth |
|---|---|---|
| GET | `/api/events` | public (catalogue paginé + filtres) |
| GET | `/api/events/{id}` | public si publié, sinon propriétaire/admin |
| POST | `/api/events` | `ROLE_ORGANIZER` + JWT |
| PATCH | `/api/events/{id}` | `EVENT_EDIT` + JWT |
| POST | `/api/events/{id}/register` | `ROLE_USER` + JWT, **sans body** |
| POST | `/api/events/{id}/cancel` | `ROLE_USER` + JWT, **sans body** |
| POST | `/api/events/{id}/publish` | `EVENT_PUBLISH` + JWT, **sans body** |
| GET | `/api/me/registrations` | `ROLE_USER` + JWT |
| GET | `/api/categories`, `/api/venues` | lecture seule |

Erreurs métier (`application/problem+json`) : `AlreadyRegistered` 409, `EventRegistrationClosed` / `CancellationClosed` / `EventNotPublishable` 422, `NotYourRegistration` 403.

## Tests

Base **test** : `.env.test.local` avec le même `DATABASE_URL` (suffixe `_test` automatique).

```bash
php bin/console doctrine:database:create --env=test --if-not-exists
php bin/console doctrine:migrations:migrate --env=test --no-interaction
php bin/phpunit
```

Tests API contractuels :

- `tests/Api/EventApiTest.php` (exercice 07)
- `tests/Api/EventApiContractTest.php` (sécurité, JWT, publish, search, etc.)

## Qualité API (cours § 9)

| Sujet | Implémentation |
|---|---|
| N+1 | Liste : `event:list` sans embed + `forceEager: false` sur la collection ; détail : `EventRelationEagerExtension` (join `category` + `venue`) |
| Mesure (§ 9.2) | `tests/Api/EventApiPerformanceTest.php` (profiler Doctrine) ; en prod, vérifier aussi volume JSON, pagination, et questions § 9.2 (dont index / filtres — sans les coder ici) |

Commandes utiles avant prod :

```bash
php bin/console debug:router
php bin/console debug:config api_platform
php bin/console api:openapi:export --output=openapi.json
php bin/phpunit
```

Debug challenge (§ 9.6) : voir `exercices/09-debug-challenge/README.md`.

## Checklist livrable API (cours § 9.7)

- [x] Opérations explicites (pas de DELETE public)
- [x] Groupes read / write (liste vs détail)
- [x] Aucun secret User exposé en JSON
- [x] Validation Symfony sur les entrées
- [x] Pagination et filtres `QueryParameter`
- [x] Sécurité par opération + `EventVoter`
- [x] Actions métier via processors (`register`, `cancel`, `publish`, création)
- [x] Provider `/me/registrations` + DTO `RegistrationView`
- [x] `exception_to_status` sur `App\Exception\...`
- [x] JWT (firewalls `login` + `api`)
- [x] OpenAPI aligné (descriptions dans le code + export CLI)
- [x] Tests API verts sur base reproductible (fixtures)
- [x] README : install, `.env`, JWT, fixtures, tests
- [x] API consommable sans Twig (JSON-LD + JWT)
- [x] N+1 maîtrisé sur le catalogue (`forceEager: false` + join ciblé au détail)

## Checklist site Symfony

- [x] Modèle Doctrine, migrations, fixtures
- [x] Catalogue, détail, filtres web
- [x] Auth web (register / login / logout)
- [x] Organisateur : CRUD + publish
- [x] Inscription / annulation (use cases)
- [x] Voters, CSRF sur actions POST web
- [x] Tests unitaires / intégration critiques
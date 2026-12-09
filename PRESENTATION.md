# EEMI Events — présentation du projet

## Résumé

**EEMI Events** est une application web de publication et de réservation d’événements. Les visiteurs consultent un catalogue filtré et s’inscrivent aux sessions ; les organisateurs créent et gèrent leurs événements (brouillon, publication) ; une **API REST** (décrite et servie par **API Platform**) expose les mêmes opérations pour des clients HTTP (mobile, SPA, intégrations). L’authentification est **par session** sur le site et **par JWT** sur l’API.

## Stack

| Domaine | Technologies |
|---------|----------------|
| Application | PHP 8.2+, **Symfony 7.4** LTS |
| Persistance | **Doctrine ORM**, migrations, **PostgreSQL** |
| Interface web | **Twig**, formulaires Symfony, Asset Mapper / Stimulus |
| API | **API Platform 5**, **State** (processors / providers), **Serializer** (groupes), **Lexik JWT**, **Nelmio CORS** |
| Sécurité | Symfony Security (rôles, firewalls `main` / `api`), **Voters** métier, règles `security` par opération API |
| Contrat API | **OpenAPI** (UI `/api/`, export `openapi.json` via CLI) |
| Qualité | PHPUnit, fixtures de démonstration, tests contractuels API |

## Architecture du projet

Couches logiques et emplacements principaux :

```
src/
├── Controller/          # Entrées HTTP web (catalogue, organisateur, auth, …)
├── Application/         # Cas d’usage / orchestration métier
├── Entity/              # Modèle domaine persistant (+ métadonnées ApiResource)
├── Repository/          # Requêtes Doctrine
├── ApiResource/         # DTO API (entrées dédiées, modèles de lecture)
├── State/               # Processors et providers API Platform
├── Doctrine/            # Extensions de requêtes API (liste publiée, eager loading)
├── Form/                # Formulaires web
├── Security/            # Voters et règles d’accès fines
└── Exception/           # Erreurs métier typées (mappées en HTTP via API Platform)

templates/               # Vues Twig
config/                  # Framework, sécurité, api_platform.yaml
openapi.json             # Export OpenAPI (généré, aligné sur le code)
```

**Double exposition** : mêmes règles métier derrière le **site** (`EventController`, `OrganizerEventController`, …) et l’**API** (opérations déclarées sur `Event`, `Category`, `Venue`, `RegistrationView`, branchées vers `Application\…`).

## Rôle des couches

| Couche | Rôle | Ne fait pas |
|--------|------|-------------|
| **Controller (web)** | Routes HTTP, formulaires, Twig, CSRF, appels aux services | Règles métier (capacité, deadline, droits fins) |
| **API Platform** | Routage `/api`, négociation de contenu, pagination, filtres `QueryParameter`, doc OpenAPI | Dupliquer la logique d’inscription / publication |
| **State (Processor / Provider)** | Relier une opération API à un cas d’usage (`RegisterToEventProcessor`, `MyRegistrationsProvider`, …) | SQL direct, contournement des voters |
| **Application** | Cas d’usage : `RegisterToEvent`, `PublishEvent`, `CreateEvent`, … ; transactions et enchaînements | Détails HTTP ou format JSON |
| **Entity** | État métier, contraintes Doctrine, opérations `Get` / `Post` / `Patch` déclarées | Gestion manuelle des réponses HTTP |
| **Repository** | Requêtes, filtres, pagination côté web | Décisions utilisateur |
| **ApiResource (DTO)** | Structurer entrées/sorties (`CreateEventInput`, `RegistrationView`) | Persistance seule |
| **Doctrine (extensions)** | Affiner les collections API (`EventPublishedCollectionExtension`, `EventRelationEagerExtension`) | Règles métier hors filtrage / perf |
| **Form** | Saisie web, validation formulaire | Remplacer l’API JSON |
| **Security (Voters)** | Autoriser / refuser (`EVENT_EDIT`, `EVENT_PUBLISH`, …) selon l’objet | Implémenter l’inscription |
| **Exception** | Signaler cas métier (complet, fermé, non publiable) | Choisir le status HTTP (config `exception_to_status`) |

La **sérialisation JSON** s’appuie sur des **groupes** (`event:list`, `event:detail`, `event:write`, `category:read`, `venue:read`, `registration:read`, …) pour contrôler les champs exposés selon l’opération.

## Schéma des communications entre couches

```mermaid
flowchart TB
  C[Client web / API]

  WEB[Controller web]
  AP[API Platform]
  FORM[Form]
  TWIG[Twig]

  SEC[Security · Voters]
  APP[Application]
  ENT[Entity]
  REP[Repository]
  EXC[Exception]

  DB[(PostgreSQL)]

  C --> WEB
  C --> AP

  WEB <--> FORM
  WEB --> TWIG
  WEB --> SEC

  AP --> SEC
  SEC --> APP

  APP --> ENT
  APP --> REP
  APP -.-> EXC
  REP --> DB
```

**Lecture** : le **flux principal** converge vers Security → Application → Entity / Repository → base. Le **site** passe par Form et Twig ; l’**API** par API Platform (opérations, State, Serializer, extensions Doctrine — détail dans le tableau ci-dessus). Les **Exception** métier remontent depuis Application ; API Platform les mappe en `application/problem+json` via `exception_to_status`.

---

Installation et comptes de démo : [README.md](README.md).
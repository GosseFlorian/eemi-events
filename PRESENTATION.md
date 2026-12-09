# EEMI Events — présentation du projet

## Résumé

**EEMI Events** est une application web de publication et de réservation d’événements. Les visiteurs consultent un catalogue filtré et s’inscrivent aux sessions ; les organisateurs créent et gèrent leurs événements (brouillon, publication) ; une **API REST** expose les mêmes opérations pour des clients HTTP (mobile, SPA, intégrations). L’authentification est **par session** sur le site et **par JWT** sur l’API.

## Stack

| Domaine | Technologies |
|---------|----------------|
| Application | PHP 8.2+, **Symfony 7.4** LTS |
| Persistance | **Doctrine ORM**, migrations, **PostgreSQL** |
| Interface web | **Twig**, formulaires Symfony, Asset Mapper / Stimulus |
| API | Controllers REST, **Serializer** (groupes de normalisation), **Lexik JWT**, **Nelmio CORS** |
| Sécurité | Symfony Security (rôles, firewall), **Voters** métier |
| Contrat API | **OpenAPI 3.1** (`openapi.json`, route `/openapi.json`) |
| Qualité | PHPUnit, fixtures de démonstration |

## Architecture du projet

Couches logiques et emplacements principaux :

```
src/
├── Controller/          # Entrées HTTP (web + API)
├── Application/         # Cas d’usage / orchestration métier
├── Entity/              # Modèle domaine persistant
├── Repository/          # Requêtes Doctrine
├── Dto/                 # Formats d’échange API (lecture / écriture)
├── Form/                # Formulaires web
├── Security/            # Voters et règles d’accès fines
└── Exception/           # Erreurs métier typées

templates/               # Vues Twig
config/                  # Framework, sécurité, packages
openapi.json             # Description du contrat REST
```

**Double exposition** : mêmes règles métier derrière le **site** (`EventController`, `OrganizerEventController`, …) et l’**API** (`ApiEventController`, `ApiCategoryController`, …).

## Rôle des couches

| Couche | Rôle | Ne fait pas |
|--------|------|-------------|
| **Controller** | Route HTTP, lecture requête, status codes, Twig ou JSON, appels aux services | Règles métier (capacité, deadline, droits fins) |
| **Application** | Cas d’usage : `RegisterToEvent`, `PublishEvent`, `CreateEventFromInput`, … ; transactions et enchaînements | SQL direct, détails HTTP |
| **Entity** | État métier, contraintes Doctrine, invariants simples | Gestion des requêtes HTTP |
| **Repository** | Requêtes, filtres, pagination (`EventRepository`, `EventListFilters`) | Décisions utilisateur |
| **Dto** | Structurer entrées/sorties API (`CreateEventInput`, `RegistrationView`) | Persistance seule |
| **Form** | Saisie web, validation formulaire | Remplacer l’API JSON |
| **Security (Voters)** | Autoriser refus (`EVENT_EDIT`, `EVENT_PUBLISH`, …) selon l’objet | Implémenter l’inscription |
| **Exception** | Signaler cas métier (complet, fermé, non publiable) | Réponse HTTP (gérée au-dessus) |

La **sérialisation JSON** s’appuie sur des **groupes** (`event:list`, `event:detail`, `category:read`, `venue:read`) pour contrôler les champs exposés.

## Schéma des communications entre couches

```mermaid
flowchart TB
  C[Client web / API]

  CTRL[Controller]
  FORM[Form]
  DTO[Dto]
  TWIG[Twig]
  SER[Serializer]

  SEC[Security · Voters]
  APP[Application]
  ENT[Entity]
  REP[Repository]
  EXC[Exception]

  DB[(PostgreSQL)]

  C --> CTRL

  CTRL <-->|saisie web| FORM
  CTRL <-->|entrée / sortie API| DTO
  CTRL --> TWIG
  CTRL --> SER

  CTRL --> SEC --> APP
  APP --> ENT
  APP --> REP
  APP -.-> EXC
  REP --> DB
  SER --> ENT
```

**Lecture** : le **flux principal** descend Controller → Security → Application → Entity / Repository → base. Le **site** passe par Form et Twig ; l’**API** par Dto et Serializer (groupes sur les Entity). Les **Exception** métier remontent depuis Application vers le Controller, qui choisit la réponse HTTP.

---

Installation et comptes de démo : [README.md](README.md).
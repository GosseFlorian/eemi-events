# EEMI Events — Cours pas à pas API Platform 5

Guide pratique du fil rouge **EEMI Events** (module API Platform 5, Symfony 7.4 LTS).  
Objectif : te dire **quoi faire**, **dans quel ordre**, et **pourquoi**, à partir du support du professeur.

> Le site Twig, Doctrine, la sécurité et les use cases existent déjà.  
> Ici on **expose** ce métier. On n’écrit **pas** un deuxième métier pour l’API.

Docs : [https://api-platform.com/docs/](https://api-platform.com/docs/)  
Version de référence du support : **API Platform 5.0.x** (5.0.2 au moment du cours).

---

## 0. C’est quoi le module ?

Dans le module Symfony on a construit :

- entités : `User`, `Event`, `Category`, `Venue`, `Registration`
- controllers Twig, services / use cases, Doctrine, Security, voters, tests

Plusieurs clients peuvent maintenant consommer **le même métier** :

```
Front office    Back office    Mobile
        \            |            /
              API Platform
                    |
            Métier Symfony
         (RegisterToEvent, CancelRegistration,
          EventVoter, Validator…)
                    |
               PostgreSQL
```

### Ce qu’API Platform automatise

À partir d’une ressource, il peut fournir :

- routes et CRUD
- sérialisation et validation
- pagination et filtres
- documentation OpenAPI
- JSON-LD / Hydra
- erreurs structurées
- sécurité **par opération**

### Ce qu’il ne doit pas remplacer

- `RegisterToEvent`
- `CancelRegistration`
- un futur `PublishEvent`
- `EventVoter`

Le processor API **appelle** le use case. Il ne recopie pas les règles (places, deadline, déjà inscrit, propriétaire).

### Objectifs du module

1. Transformer le projet Symfony existant en API
2. Exposer seulement les opérations utiles
3. Contrôler ce qui est lu et écrit
4. Filtrer, trier, paginer
5. Sécuriser chaque opération
6. Créer des opérations métier (register, publish…)
7. Utiliser DTO, Provider et Processor quand le CRUD ne suffit plus
8. Documenter avec OpenAPI
9. Tester les contrats
10. Rendre l’API consommable par plusieurs clients

### Idée centrale (à retenir pour tout le module)

```
Client HTTP
    → opération API Platform (Get, Post, Patch…)
        → sécurité (rôle / voter)
        → validation
        → Provider (lecture) ou Processor (écriture)
            → use case métier si l’action n’est pas un CRUD bête
                → Repository → PostgreSQL
        → JSON (souvent JSON-LD) + doc OpenAPI
```

---

## Où tu en es maintenant

### Déjà en place dans `eemi-events`

- API Platform installé, config dans `config/packages/api_platform.yaml` (titre, version, `patch_formats` merge-patch)
- `Event`, `Category` et `Venue` portent déjà `#[ApiResource]` avec des opérations explicites
- groupes `event:read` commencés sur `Event` (pas encore `event:list` / `event:detail` / `event:write`)
- métier web : `RegisterToEvent`, `CancelRegistration`, `EventVoter` (`EVENT_EDIT`, `EVENT_DELETE`, `EVENT_PUBLISH`)
- exceptions dans `App\Exception` (pas `App\Domain\Exception` comme sur certaines slides)
- un **REST manuel** : `src/Controller/ApiEventController.php` sur `GET /api/events`, `GET /api/events/{id}`, inscription

### Point de collision à traiter en premier

API Platform veut aussi `GET /api/events` et `GET /api/events/{id}`.  
Tant que `ApiEventController` existe, les deux se battent pour les mêmes URLs.

Avant d’avancer sur les exercices API Platform :

- retire (ou commente) les routes manuelles de `ApiEventController` qui recouvrent `/api/events`
- garde le **use case** `RegisterToEvent` : c’est lui que le processor appellera plus tard
- vérifie avec `php bin/console debug:router` qu’une seule route répond à `GET /api/events`

Le REST manuel du module Symfony servait à **comprendre** une API. API Platform le remplace comme infrastructure. Le métier, lui, reste.

### Écart avec l’exercice 01

Le cours demande pour `Category` et `Venue` : **GET collection + GET item seulement**, aucune écriture publique.  
Aujourd’hui ces deux entités déclarent aussi `Post` et `Patch`. L’exercice 01 consiste à les retirer.

`Event` est déjà plus proche du cours : `GetCollection`, `Get`, `Post`, `Patch`, pas de `Delete`.

---

## Commandes de survie

```bash
symfony serve -d

# ce qu’API Platform a généré
php bin/console debug:router
php bin/console debug:config api_platform

# doc interactive et spec
# http://localhost:8000/api/
php bin/console api:openapi:export
php bin/console api:openapi:export --yaml
php bin/console api:openapi:export --output=openapi.json

composer show api-platform/core
php bin/console cache:clear
php bin/phpunit
```

Sous PowerShell, à la place de `grep` :

```powershell
php bin/console debug:router | Select-String api
```

---

# PARTIE 1 — Installer et exposer

**But :** une API dont le contrat public est **choisi**, pas « tout le CRUD parce que l’attribut était vide ».

## 1.1 Installer (déjà fait chez toi)

Depuis `eemi-events/` :

```bash
symfony composer require api
composer show api-platform/core
symfony serve -d
```

Ouvre `http://localhost:8000/api/`.

Intégration Symfony : [https://api-platform.com/docs/symfony/](https://api-platform.com/docs/symfony/)

## 1.2 Configuration de base

`config/packages/api_platform.yaml` :

```yaml
api_platform:
    title: 'EEMI Events API'
    description: 'API de la plateforme EEMI Events'
    version: '1.0.0'
```

Vérifie : `php bin/console debug:config api_platform`.

Le PATCH JSON Merge Patch (partie suivante) se déclare ici :

```yaml
api_platform:
    patch_formats:
        json:
            - 'application/merge-patch+json'
```

C’est déjà dans ton fichier. Une requête typique :

```http
PATCH /api/events/42
Content-Type: application/merge-patch+json

{ "capacity": 120 }
```

Doc : [content negotiation](https://api-platform.com/docs/core/content-negotiation/).

## 1.3 Première ressource

```php
use ApiPlatform\Metadata\ApiResource;

#[ApiResource]
#[ORM\Entity(repositoryClass: EventRepository::class)]
class Event
{
}
```

API Platform détecte `Event` et, **par défaut**, expose en général :

| Méthode | URL |
|---|---|
| GET | `/api/events` |
| POST | `/api/events` |
| GET | `/api/events/{id}` |
| PATCH | `/api/events/{id}` |
| DELETE | `/api/events/{id}` |

Ce n’est pas parce qu’une opération existe automatiquement qu’elle doit rester publique.

## 1.4 Expliciter les opérations

Approche du cours (et déjà celle de ton `Event`) :

```php
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;

#[ApiResource(
    operations: [
        new GetCollection(),
        new Get(),
        new Post(),
        new Patch(),
    ]
)]
class Event
{
}
```

Contrat obtenu :

- `GET /api/events`
- `GET /api/events/{id}`
- `POST /api/events`
- `PATCH /api/events/{id}`
- `DELETE` **non déclaré** → absent du contrat

Le contrat public devient intentionnel. OpenAPI (`/api/` et `api:openapi:export`) doit refléter exactement ça.

## 1.5 Collection vs item

| Opération | Rôle | Exemple |
|---|---|---|
| `GetCollection` | plusieurs ressources | `GET /api/events` |
| `Post` | création | `POST /api/events` |
| `Get` | une ressource | `GET /api/events/42` |
| `Patch` | modification partielle | `PATCH /api/events/42` |
| `Delete` | suppression | `DELETE /api/events/42` |

`GET /api/events` et `POST /api/events` portent sur la **collection**.  
`GET`, `PATCH`, `DELETE` avec `{id}` portent sur un **item**.

## 1.6 OpenAPI n’est pas « la page Swagger »

- interface : `/api/`
- spécification : `/docs.jsonopenapi` (et l’export CLI)

OpenAPI est un **contrat lisible par une machine** (front, mobile, tests, partenaires).  
[Documentation OpenAPI](https://api-platform.com/docs/core/openapi/).

## 1.7 JSON-LD et IRI

Une relation peut apparaître ainsi :

```json
{
  "@id": "/api/events/42",
  "@type": "Event",
  "title": "Symfony Live",
  "category": "/api/categories/3"
}
```

`/api/categories/3` est une **IRI** : une URL stable qui identifie la catégorie. Le client peut la suivre. On ne duplique pas tout l’objet dans chaque réponse (voir partie 2).

## 1.8 Entité Doctrine ≠ contrat public

L’entité peut contenir `internalNotes`, `password`, `organizer`, dates techniques.  
Le contrat public ne reprend que ce dont les clients ont besoin : `id`, `title`, `description`, `startsAt`, `venue`, `category`…

Le modèle de base n’est pas automatiquement le bon contrat API. Les groupes (partie 2) servent à ça.

## Exercice 01 — Première resource

Exposer :

- **Event** : GET collection + GET item (POST/PATCH peuvent attendre la sécurité ; le slide demande au minimum la lecture, et **aucune suppression publique**)
- **Category** : GET collection + GET item
- **Venue** : GET collection + GET item

Contraintes :

- aucune suppression publique
- résultat vérifié dans `/api/`
- OpenAPI reflète **exactement** les opérations choisies

**Chez toi :** enlève `Post` et `Patch` de `Category` et `Venue` tant que le cours ne demande pas de les écrire via l’API. Retire le contrôleur REST manuel qui double `/api/events`.

**Checkpoint partie 1 :** `/api/` liste les trois ressources en lecture, pas de DELETE, une seule route pour `GET /api/events`.

---

# PARTIE 2 — Contrat de données

**But :** lecture et écriture n’exposent pas les mêmes champs. Aucun secret ne sort.

## 2.1 Serialization groups

Sur les propriétés :

```php
use Symfony\Component\Serializer\Attribute\Groups;

#[Groups(['event:read'])]
private string $title = '';

#[Groups(['event:read'])]
private \DateTimeImmutable $startsAt;

#[Groups(['event:write'])]
private int $capacity = 1;
```

Sans groupe, le champ n’entre pas dans ce contrat. Un champ sans `#[Groups]` reste interne.

## 2.2 Normalisation vs dénormalisation

```php
#[ApiResource(
    normalizationContext: ['groups' => ['event:read']],
    denormalizationContext: ['groups' => ['event:write']],
    operations: [
        // ...
    ]
)]
```

| Sens | Mot | Groupe | Résultat |
|---|---|---|---|
| Entité → JSON | normalisation (lecture) | `event:read` | ce que le client **reçoit** |
| JSON → objet | dénormalisation (écriture) | `event:write` | ce que le client **peut envoyer** |

Read et write n’ont pas besoin d’exposer les mêmes champs.  
Exemple : `id` et `status` en lecture, pas en écriture (sinon le client choisit son statut).

## 2.3 Groupes par opération

La liste est plus légère que le détail :

```php
new GetCollection(
    normalizationContext: ['groups' => ['event:list']],
),
new Get(
    normalizationContext: ['groups' => ['event:detail']],
),
```

Liste :

```json
{
  "id": 42,
  "title": "Symfony Live",
  "startsAt": "..."
}
```

`event:detail` ajoute description, lieu, catégorie, capacité, etc.

Tu peux mettre une propriété dans plusieurs groupes : `#[Groups(['event:list', 'event:detail'])]`.

## 2.4 Protéger User

À ne **jamais** mettre dans un groupe de lecture :

```php
#[Groups(['user:read'])]
private string $password;
```

Les groupes font partie de la **sécurité du contrat**. Jamais :

- hash de mot de passe
- token, secret, reset token
- données privées inutiles au client

Si `organizer` est une relation vers `User`, le groupe de `User` décide de ce qui fuit dans le JSON de l’événement. Vérifie la réponse réelle, pas seulement l’entité `Event`.

## 2.5 Relations : IRI ou embed ?

IRI (défaut utile) :

```json
{ "category": "/api/categories/3" }
```

Embed (objet inclus) : plus confortable pour un écran, plus gros, plus couplé.

```php
#[Groups(['event:read'])]
#[ORM\ManyToOne(inversedBy: 'events')]
private ?Category $category = null;
```

API Platform représente la relation par IRI si `Category` est elle-même une ressource API. Pour embedder, on met les groupes de `Category` dans le contexte de normalisation (et on fait attention au N+1, partie 9).

Choix d’architecture :

1. taille de la réponse
2. nombre d’appels client
3. couplage
4. réutilisation du contrat `Category`
5. profondeur (event → category → events → … = boucle)

Ne pas tout embedder « pour simplifier le frontend ».

## 2.6 Validation Symfony réutilisée

```php
#[Assert\NotBlank]
#[Assert\Length(min: 3, max: 150)]
#[Groups(['event:write'])]
private string $title = '';

#[Assert\Positive]
#[Groups(['event:write'])]
private int $capacity = 1;
```

API Platform lance le Validator **avant** la persistance. Les contraintes déjà écrites sur `Event` servent à l’API. Inutile de les réécrire dans un controller.

Body invalide :

```json
{ "title": "", "capacity": -5 }
```

À vérifier dans la réponse :

- statut HTTP (souvent 422)
- champs concernés
- message compréhensible
- pas de stack trace en production

## 2.7 Problem Details

Format d’erreur prévisible (RFC 7807 / `application/problem+json`) :

```yaml
api_platform:
    error_formats:
        jsonproblem:
            mime_types:
                - 'application/problem+json'
```

Tous les clients lisent les erreurs de la même façon.  
[Content negotiation](https://api-platform.com/docs/core/content-negotiation/).

## Exercice 02 — Contrat de données

Pour `Event` :

1. créer `event:list`
2. créer `event:detail`
3. créer `event:write`
4. ne jamais exposer une donnée sensible de `User` (teste un GET et regarde le JSON)
5. vérifier OpenAPI (les champs write n’apparaissent pas comme s’ils étaient tous lisibles n’importe comment)
6. envoyer volontairement un body invalide et lire l’erreur

Question du cours (à trancher, pas un champ magique) : **quelles propriétés ne doivent être visibles que pour un organisateur ?**  
Pistes : notes internes, brouillon non publié, e-mail de l’organisateur. Si le public ne doit pas voir un draft, ce n’est pas qu’un groupe : c’est aussi un filtre / une sécurité (parties 3 et 4).

**Checkpoint partie 2 :** un GET liste ne contient pas la description complète si tu l’as réservée au détail ; un POST avec `capacity: -1` est refusé ; aucun `password` dans le JSON.

---

# PARTIE 3 — Pagination et filtres

**But :** `GET /api/events` ne renvoie pas toute la table, et les critères de recherche sont explicites.

## 3.1 Pagination

```yaml
api_platform:
    defaults:
        pagination_items_per_page: 20
```

Ou sur la ressource :

```php
#[ApiResource(
    paginationItemsPerPage: 12,
)]
class Event
{
}
```

Exemple : `GET /api/events?page=2`.

Pourquoi limiter : payload plus petit, perfs, mobile, protection contre une collection énorme.

## 3.2 Filtres : approche API Platform 5

À ne pas prendre comme point de départ (legacy) :

```php
#[ApiFilter(SearchFilter::class)]
```

Approche du cours : **`QueryParameter`** sur l’opération.

Les paramètres sont :

- explicites
- documentés dans OpenAPI
- validables
- attachés à **une** opération (la collection, pas un PATCH)

[Filtres](https://api-platform.com/docs/core/filters/).

## 3.3 Recherche partielle

```php
use ApiPlatform\Doctrine\Orm\Filter\PartialSearchFilter;
use ApiPlatform\Metadata\QueryParameter;

new GetCollection(
    parameters: [
        'title' => new QueryParameter(
            filter: new PartialSearchFilter(),
            property: 'title',
        ),
    ],
)
```

`GET /api/events?title=symfony` → titres qui **contiennent** « symfony ».

## 3.4 Filtre exact

```php
use ApiPlatform\Doctrine\Orm\Filter\ExactFilter;

'status' => new QueryParameter(
    filter: new ExactFilter(),
    property: 'status',
),
```

`GET /api/events?status=published`

## 3.5 Relation par IRI

```php
use ApiPlatform\Doctrine\Orm\Filter\IriFilter;

'category' => new QueryParameter(
    filter: new IriFilter(),
    property: 'category',
),
```

`GET /api/events?category=/api/categories/3`

Le client envoie l’IRI, pas un id inventé dans un format maison.

## 3.6 Date

```php
use ApiPlatform\Doctrine\Orm\Filter\DateFilter;

'startsAt' => new QueryParameter(
    filter: new DateFilter(),
    property: 'startsAt',
),
```

`GET /api/events?startsAt[after]=2026-11-01`

`DateFilter` garde le vocabulaire `before` / `after`.

## 3.7 Tri

```php
use ApiPlatform\Doctrine\Orm\Filter\SortFilter;

'sortDate' => new QueryParameter(
    filter: new SortFilter(),
    property: 'startsAt',
),
```

`GET /api/events?sortDate=asc`  
`SortFilter` est le choix du cours pour le code nouveau. Le nom du **paramètre** (`sortDate`) et la **propriété** Doctrine (`startsAt`) ne sont pas obligés d’être identiques.

## 3.8 Recherche multi-champs

```php
use ApiPlatform\Doctrine\Orm\Filter\FreeTextQueryFilter;

'search' => new QueryParameter(
    filter: new FreeTextQueryFilter(
        new PartialSearchFilter(),
    ),
    properties: ['title', 'description'],
),
```

`GET /api/events?search=symfony` cherche dans le titre **et** la description.

Tu peux regrouper plusieurs `QueryParameter` dans le même tableau `parameters` de `GetCollection`.

## Exercice 03 — Filtres

Sur `GET /api/events`, ajouter :

| Paramètre | Comportement |
|---|---|
| `title` | recherche partielle |
| `status` | exact |
| `category` | IRI |
| `startsAt` | date (`after` / `before`) |
| `sortDate` | asc / desc sur `startsAt` |

Tester **au moins 5 URLs**. Chaque paramètre doit apparaître dans OpenAPI.

**Checkpoint partie 3 :** `?page=2` ne renvoie pas toute la base ; `?status=draft` et `?status=published` ne renvoient pas le même jeu ; un paramètre inconnu n’est pas un filtre silencieux inventé par toi.

---

# PARTIE 4 — Security

**But :** API Platform n’a pas un deuxième système de sécurité. Il utilise le composant Symfony déjà en place.

```
API Platform
    utilise
Roles, Voters, User, Firewall, Authentication
    de
Symfony Security
```

Donc `EventVoter` et les rôles du module Symfony restent la source de vérité.

## 4.1 Sécurité sur une opération

Rôle :

```php
new Post(
    security: "is_granted('ROLE_ORGANIZER')",
),
```

Voter (l’objet chargé est `object`) :

```php
new Patch(
    security: "is_granted('EVENT_EDIT', object)",
),
```

`object` = l’`Event` déjà chargé. C’est le même attribut que dans Twig : `is_granted('EVENT_EDIT', event)`.

Dans ton projet, les constantes sont `EVENT_EDIT`, `EVENT_DELETE`, `EVENT_PUBLISH` (`src/Security/EventVoter.php`). L’admin passe ; sinon il faut être l’organisateur de **cet** événement.

## 4.2 Public / privé, opération par opération

| Opération | Qui |
|---|---|
| GET collection | public (en pratique : événements **publiés**) |
| GET item | public si publié |
| POST event | `ROLE_ORGANIZER` |
| PATCH event | `EVENT_EDIT` (owner ou admin) |
| DELETE event | admin ou owner, selon ta règle (`EVENT_DELETE`) — et seulement si tu déclares DELETE |
| register | utilisateur connecté |
| cancel | l’utilisateur **concerné** |

La sécurité se pense **opération par opération**. Un GET public ne rend pas le PATCH public.

## 4.3 Ne pas dupliquer l’ownership

```php
new Patch(
    security: "is_granted('EVENT_EDIT', object)",
)
```

Twig, controller Symfony et API Platform appellent le **même** voter. Tu ne réécris pas `if ($event->getOrganizer() === $user)` dans le processor.

## 4.4 `securityPostDenormalize` : quand ?

Cas : un client PATCH et tente de **changer le propriétaire** (ou un champ qui change le droit).

Il faut parfois comparer l’objet **avant** et **après** dénormalisation. API Platform permet un contrôle post-dénormalisation.

Nuance du cours :

- ownership simple → le voter sur l’opération suffit souvent
- règle qui dépend des **nouvelles** valeurs (nouveau `organizer`, nouveau `status`) → contrôle après dénormalisation, ou mieux : ces champs **ne sont pas** dans `event:write`

Le plus sûr pour `organizer` et `status` : ne pas les accepter dans le body. La publication passe par une opération métier (partie 5), pas par `{"status": "published"}`.

Doc : [sécurité Symfony / API Platform](https://api-platform.com/docs/main/symfony/security/).

## 4.5 Filtrer une collection selon l’utilisateur

Mauvaise idée :

- `GET /api/registrations` renvoie **toutes** les inscriptions
- le frontend masque celles des autres

Correct : la requête est **déjà** filtrée côté serveur.

Pour une collection liée aux permissions :

1. Provider custom
2. extension Doctrine
3. requête repository filtrée

La doc recommande de filtrer au niveau du provider / de la query.  
« Mes inscriptions » n’est pas `GET /api/registrations?user=42` : le client ne choisit pas l’utilisateur (partie 6).

Même idée pour le catalogue public : un anonyme ne doit pas lister les `draft`. Ce n’est pas au front de les cacher.

## Exercice 04 — Security

Configurer :

- lecture publique des événements **publiés**
- création réservée à `ROLE_ORGANIZER`
- modification via `EVENT_EDIT`
- utilisateur normal : interdit de modifier un `Event`
- admin : autorisé

Tester avec : anonyme, utilisateur, organisateur propriétaire, **autre** organisateur, admin.

**Checkpoint partie 4 :** l’autre organisateur reçoit 403 sur le PATCH ; l’anonyme lit un publié et ne lit pas un brouillon (404 plutôt que 403 si tu ne veux pas révéler qu’il existe).

---

# PARTIE 5 — Opérations métier

**But :** le domaine a des **actions** (`register`, `publish`, `cancel`), pas seulement des PATCH génériques.

```
CRUD     POST /api/events
         PATCH /api/events/42

Métier   POST /api/events/42/register
         POST /api/events/42/publish
         POST /api/events/42/cancel
```

## 5.1 Pas de custom controller en premier réflexe

À éviter : un controller Symfony dès qu’une URL sort du CRUD.

Ordre recommandé par API Platform :

**Provider → Processor → DTO → Voter → Validator**, et seulement ensuite un controller custom.

Pourquoi : doc OpenAPI, séparation, réutilisation si un autre transport apparaît plus tard.  
[Controllers](https://api-platform.com/docs/symfony/controllers/).

Tu as déjà `ApiEventController` pour le TP REST manuel. Pour ce module, l’inscription API doit devenir un **processor** qui appelle `RegisterToEvent`, pas un troisième copier-coller des `if`.

## 5.2 Provider : d’où vient l’état lu ?

```php
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;

final class ExampleProvider implements ProviderInterface
{
    public function provide(
        Operation $operation,
        array $uriVariables = [],
        array $context = [],
    ): object|array|null {
        // ...
    }
}
```

Question à laquelle il répond : « d’où vient l’état que je veux lire ? »

## 5.3 Processor : que faire quand on modifie l’état ?

```php
use ApiPlatform\State\ProcessorInterface;

final class ExampleProcessor implements ProcessorInterface
{
    public function process(
        mixed $data,
        Operation $operation,
        array $uriVariables = [],
        array $context = [],
    ): mixed {
        // ...
    }
}
```

[State processors](https://api-platform.com/docs/core/state-processors/).

## 5.4 Lire vs muter

| | Lecture | Écriture |
|---|---|---|
| Exemple | `GET /api/events` | `POST /api/events` |
| Extension | Provider | Processor |

En Doctrine simple, API Platform fournit **déjà** un provider et un processor. Tu n’écris les tiens que lorsque le comportement par défaut ne convient pas (action métier, read model, agrégat).

## 5.5 DTO : le contrat d’entrée n’est pas la table

Créer un `Event` en exposant l’entité entière fuit trop de détails (`status`, `organizer`, `slug`…).

```php
final class CreateEventInput
{
    public string $title;
    public string $description;
    public string $startsAt;
    public string $endsAt;
    public int $capacity;
}
```

| Mot | Rôle |
|---|---|
| Entité Doctrine | persistance + règles métier |
| API Resource | ce qui est exposé |
| DTO | contrat d’entrée ou de sortie **d’une opération** |

Validation collée au body :

```php
use Symfony\Component\Validator\Constraints as Assert;

final class CreateEventInput
{
    #[Assert\NotBlank]
    #[Assert\Length(min: 3, max: 150)]
    public string $title = '';

    #[Assert\NotBlank]
    public string $description = '';

    #[Assert\Positive]
    public int $capacity = 1;
}
```

## 5.6 Création : processor qui délègue

```php
new Post(
    input: CreateEventInput::class,
    processor: CreateEventProcessor::class,
    security: "is_granted('ROLE_ORGANIZER')",
),
```

Chaîne : JSON → `CreateEventInput` → validation → processor → use case → `Event`.

```php
/**
 * @implements ProcessorInterface<CreateEventInput, Event>
 */
final class CreateEventProcessor implements ProcessorInterface
{
    public function __construct(
        private CreateEvent $createEvent,
    ) {
    }

    public function process(
        mixed $data,
        Operation $operation,
        array $uriVariables = [],
        array $context = [],
    ): Event {
        if (!$data instanceof CreateEventInput) {
            throw new \LogicException('Invalid input.');
        }

        return ($this->createEvent)($data);
    }
}
```

Le processor **orchestre** l’interface API. Le use case **porte** le métier (slug, organizer = utilisateur connecté, statut `draft`, deadline).  
Ton projet n’a pas encore de classe `CreateEvent` : le formulaire Twig fait ce travail aujourd’hui. Si tu introduis l’API de création, extrais ce métier une fois et fais appeler le **même** service par le formulaire et par le processor. Ne le réécris pas dans le processor.

## 5.7 Opération `register`

Sur la ressource `Event` :

```php
new Post(
    uriTemplate: '/events/{id}/register',
    read: true,
    deserialize: false,
    processor: RegisterToEventProcessor::class,
    security: "is_granted('ROLE_USER')",
),
```

`POST /api/events/42/register` — pas de body si l’action n’en a pas besoin.

- `uriTemplate` est relatif au préfixe `/api`
- `read: true` : API Platform charge l’`Event` (donc `$data` est l’événement)
- `deserialize: false` : pas de JSON à transformer

Processor (le cours le coupe en deux slides ; le voici en entier) :

```php
use Symfony\Bundle\SecurityBundle\Security;

/**
 * @implements ProcessorInterface<Event, Registration>
 */
final class RegisterToEventProcessor implements ProcessorInterface
{
    public function __construct(
        private Security $security,
        private RegisterToEvent $registerToEvent,
    ) {
    }

    public function process(
        mixed $data,
        Operation $operation,
        array $uriVariables = [],
        array $context = [],
    ): Registration {
        if (!$data instanceof Event) {
            throw new \LogicException('Event expected.');
        }

        $user = $this->security->getUser();
        if (!$user instanceof User) {
            throw new \LogicException('Authenticated user expected.');
        }

        return ($this->registerToEvent)($user, $data);
    }
}
```

Même use case que le bouton Twig :

- mêmes règles
- mêmes exceptions
- mêmes tests métier
- deux interfaces (HTML et JSON)

**L’API n’est pas un deuxième backend métier.**

## 5.8 DTO de sortie

Parfois on ne sérialise pas l’entité `Registration` (boucle user / event / password).

```php
final readonly class RegistrationView
{
    public function __construct(
        public int $id,
        public string $status,
        public int $eventId,
        public string $eventTitle,
    ) {
    }
}
```

`Registration` → `RegistrationView` → JSON. L’opération peut déclarer un `output`.

## 5.9 Erreurs métier → statuts HTTP

Exceptions déjà dans le projet :

- `App\Exception\AlreadyRegistered`
- `App\Exception\EventRegistrationClosed`

(Le slide écrit `App\Domain\Exception\...`. **Adapte le namespace au tien**, sinon le mapping ne se déclenche pas.)

Objectif : des erreurs API cohérentes.

| Situation | Statut typique |
|---|---|
| déjà inscrit | 409 Conflict |
| inscriptions fermées, event passé, incomplet | 422 (ou 409 si **tu** le documentes — choisis et tiens-le) |

À éviter : `200 { "error": "..." }`.

```yaml
api_platform:
    exception_to_status:
        App\Exception\AlreadyRegistered: 409
        App\Exception\EventRegistrationClosed: 422
```

Le métier ne connaît pas HTTP. La couche API traduit l’exception. Ajoute `NotYourRegistration` et `CancellationClosed` quand tu exposeras l’annulation.

## Exercice 05 — Opération métier

Créer `POST /api/events/{id}/publish`.

Contraintes :

- organisateur propriétaire ou admin (`EVENT_PUBLISH`)
- l’événement doit être valide
- un événement passé ne peut pas être publié
- réutiliser le métier (un use case `PublishEvent`, pas 40 lignes dans le processor)
- pas de gros controller custom
- opération visible dans OpenAPI
- au moins un test API

**Checkpoint partie 5 :** `POST .../register` passe par `RegisterToEvent` ; un deuxième appel lève `AlreadyRegistered` et l’API répond **409**, pas 500 et pas 200.

---

# PARTIE 6 — Read models

**But :** certaines lectures ne sont pas « la table Registration avec un filtre choisi par le client ».

## 6.1 `GET /api/me/registrations`

Ce besoin **n’est pas** :

```http
GET /api/registrations?user=/api/users/7
```

Le client ne choisit pas l’utilisateur. Le serveur utilise l’identité authentifiée.

## 6.2 DTO exposé comme ressource

```php
#[ApiResource(
    operations: [
        new GetCollection(
            uriTemplate: '/me/registrations',
            provider: MyRegistrationsProvider::class,
            security: "is_granted('ROLE_USER')",
        ),
    ],
)]
final readonly class RegistrationView
{
    public function __construct(
        public int $id,
        public string $status,
        public string $eventTitle,
        public \DateTimeImmutable $startsAt,
    ) {
    }
}
```

URI : `/api/me/registrations`  
Provider : `MyRegistrationsProvider`  
Sécurité : `ROLE_USER`

## 6.3 Provider

```php
/**
 * @implements ProviderInterface<RegistrationView>
 */
final class MyRegistrationsProvider implements ProviderInterface
{
    public function __construct(
        private Security $security,
        private RegistrationRepository $registrations,
    ) {
    }

    public function provide(
        Operation $operation,
        array $uriVariables = [],
        array $context = [],
    ): array {
        $user = $this->security->getUser();
        if (!$user instanceof User) {
            return [];
        }

        return array_map(
            static fn (Registration $registration) => RegistrationView::fromEntity($registration),
            $this->registrations->findForUser($user),
        );
    }
}
```

Il te manque encore `RegistrationView::fromEntity()` et `RegistrationRepository::findForUser()`. Le repository a déjà `findFor(User, Event)` pour une inscription précise : ajoute une méthode qui liste celles de l’utilisateur, sans accepter un id venu de la query string.

La sécurité de l’opération doit déjà exiger `ROLE_USER`. Le `return []` est une ceinture si `getUser()` n’est pas un `User`. Ne t’en sers pas pour « autoriser les anonymes avec une liste vide » si le contrat dit 401.

## 6.4 Entité API ou ressource dédiée ?

**Entité + `#[ApiResource]`** convient si :

- CRUD simple
- le modèle est proche du contrat
- projet petit ou moyen

**Ressource / DTO + Provider + Processor**, entité interne, si :

- le contrat public diffère du modèle Doctrine
- plusieurs sources de données
- métier plus complexe
- besoin de découplage

`Event` en ressource entité : adapté au catalogue.  
`/me/registrations` en DTO : adapté, parce que la forme et le filtre ne sont pas « toute la table ».

## 6.5 Ne pas sur-architecturer

Mauvais réflexe : DTO + Provider + Processor pour chaque GET simple.  
Le provider Doctrine existe déjà.

Un provider custom se justifie pour :

1. un read model spécifique (`/me/...`)
2. une API externe
3. une agrégation
4. une collection filtrée par permission
5. une représentation différente de l’entité

L’extension doit répondre à un problème, pas à une mode.

## 6.6 CQRS, en une phrase

- **Lecture** : Provider + DTO de lecture
- **Écriture** : Processor + input + use case

Ce n’est pas obligatoire partout. Sur EEMI Events, on le fait **là où le contrat y gagne** (inscription, mes inscriptions, publication), pas sur `GET /api/categories`.

---

# PARTIE 7 — Auth API (JWT)

**But :** le site peut rester en session / cookie. Une API pour plusieurs clients peut utiliser un token. **Même** `User`, **mêmes** rôles, **mêmes** voters.

```
Client --identifiants--> POST /api/login_check
       <-- JWT --
Client --Authorization: Bearer ...--> API
```

## 7.1 Installer LexikJWTAuthenticationBundle

```bash
composer require lexik/jwt-authentication-bundle
php bin/console lexik:jwt:generate-keypair
```

Vérifier :

- clés privées **hors Git**
- passphrase en variable d’environnement

[LexikJWTAuthenticationBundle](https://github.com/lexik/LexikJWTAuthenticationBundle).

## 7.2 Firewalls

Exemple de structure (l’**ordre** des firewalls doit coller à ton `security.yaml` actuel ; le firewall `api` ne doit pas avaler le login du site) :

```yaml
security:
    firewalls:
        login:
            pattern: ^/api/login
            stateless: true
            json_login:
                check_path: /api/login_check
                username_path: email
                password_path: password
                success_handler: lexik_jwt_authentication.handler.authentication_success
                failure_handler: lexik_jwt_authentication.handler.authentication_failure

        api:
            pattern: ^/api
            stateless: true
            jwt: ~
```

`stateless: true` : pas de session pour ces firewalls. Chaque requête porte son token.  
`username_path: email` : ton `User` s’authentifie par e-mail, pas par un pseudo.

Le firewall du site (form login) reste pour Twig. Deux entrées, un seul utilisateur en base.

## 7.3 Tester le login

```bash
curl -X POST http://localhost:8000/api/login_check \
  -H "Content-Type: application/json" \
  -d "{\"email\": \"user@example.com\", \"password\": \"password\"}"
```

Réponse :

```json
{ "token": "eyJ..." }
```

## 7.4 Route protégée

```bash
curl http://localhost:8000/api/me/registrations \
  -H "Authorization: Bearer eyJ..."
```

| Code | Sens |
|---|---|
| 401 Unauthorized | pas de token, ou token invalide |
| 403 Forbidden | token valide, droit insuffisant |

401 n’est pas 403. Un user connecté qui POST un événement (réservé organizer) est **403**, pas 401.

## 7.5 Le JWT n’est pas le métier

À ne jamais écrire : « si le token existe, l’action est autorisée ».

| | Question | Outil |
|---|---|---|
| Authentification | Qui es-tu ? | JWT (ou session sur le site) |
| Autorisation | As-tu le droit ? | rôle, voter, ownership |

Le token prouve l’identité. `EVENT_EDIT` décide du droit.

## 7.6 CORS

Un front séparé (`http://localhost:3000`) a besoin de CORS.  
En production, ne mets pas `allow_origin: ['*']` dès que tu envoies des credentials ou des règles sensibles. Limite les origines autorisées. Vérifie ce qui existe déjà dans le projet avant d’ajouter un bundle.

## Exercice 06 — JWT + security

Rendre fonctionnel :

| Requête | Accès |
|---|---|
| `POST /api/login_check` | obtenir un token |
| `GET /api/events` | public |
| `GET /api/me/registrations` | authentifié |
| `POST /api/events/{id}/register` | authentifié |
| `POST /api/events` | organizer |

Tester (curl ou Swagger) : sans token, token USER, token ORGANIZER, token ADMIN.

**Checkpoint partie 7 :** le même voter refuse un organizer qui n’est pas propriétaire, que l’appel vienne du site ou de `Authorization: Bearer`.

---

# PARTIE 8 — OpenAPI et tests

**But :** le contrat est un livrable. Une autre équipe doit comprendre routes, payloads, statuts, paramètres, auth, réponses et erreurs **sans lire ton PHP**.

Swagger n’est pas « une jolie page automatique ». OpenAPI est un contrat machine-readable.

- interface : `/api/`
- JSON : `/docs.jsonopenapi`
- CLI : `php bin/console api:openapi:export`

## 8.1 Décrire une opération

```php
new Post(
    uriTemplate: '/events/{id}/register',
    security: "is_granted('ROLE_USER')",
    description: 'Inscrit l’utilisateur connecté à un événement',
    processor: RegisterToEventProcessor::class,
),
```

Ajoute si c’est utile : résumé, description, exemples, schémas d’entrée et de sortie. Une opération sans body doit se voir comme telle dans la doc.

## 8.2 Exporter

```bash
php bin/console api:openapi:export --output=openapi.json
```

API Platform 5 génère de l’**OpenAPI 3.2** par défaut. Pour un outil qui ne lit que la 3.0 :

```bash
php bin/console api:openapi:export --spec-version=3.0.0 --output=openapi-3.0.json
```

## 8.3 Tests : le bon package

```bash
composer require --dev api-platform/test:^5.0
```

Import **moderne** :

```php
use ApiPlatform\Test\ApiTestCase;
```

L’ancien namespace du Symfony bundle est déprécié en API Platform 5.  
[Testing](https://api-platform.com/docs/core/testing/).

## 8.4 Premier test

```php
final class EventApiTest extends ApiTestCase
{
    public function testPublicCanListEvents(): void
    {
        static::createClient()->request('GET', '/api/events');

        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame(
            'content-type',
            'application/ld+json; charset=utf-8',
        );
    }
}
```

Le test vérifie le succès **et** le content-type JSON-LD. Si tu forces un autre format, adapte l’en-tête attendu à la config réelle.

## 8.5 Lire le JSON

```php
$response = static::createClient()->request('GET', '/api/events');
$data = $response->toArray();

self::assertArrayHasKey('member', $data);
```

En JSON-LD / Hydra, les éléments de la collection sont dans `member` (selon la version et la config : vérifie **une** réponse réelle avant de figer le test). `totalItems` accompagne souvent la pagination.

## 8.6 Test authentifié

1. obtenir un token (`POST /api/login_check`)
2. envoyer `Authorization: Bearer`
3. appeler l’opération
4. vérifier le statut

Ne te contente pas de cliquer dans Swagger pour les cas critiques. Un contrat critique est testé automatiquement.

Tu peux réutiliser les fixtures / users de test du module Symfony. La base de test doit être reproductible (`doctrine:fixtures:load` ou factories dans le test), pas « ça marche sur ma base locale ».

## 8.7 Tester les filtres

```php
$client = static::createClient();
$response = $client->request(
    'GET',
    '/api/events?status=published&sortDate=asc',
);

self::assertResponseIsSuccessful();
```

Puis vérifie : seulement les événements attendus, le bon ordre, une pagination cohérente. Un 200 avec la liste complète dans le désordre est un test faible.

## 8.8 Tester `register`

Minimum :

| Cas | Attendu |
|---|---|
| anonyme | 401 |
| user | succès |
| même user une deuxième fois | 409 |
| événement complet | 422 ou 409, **selon le contrat choisi** |
| événement passé | refus |

Le test API **complète** les tests unitaires du use case. Il ne les remplace pas : PHPUnit sur `RegisterToEvent` prouve la règle ; le test API prouve que HTTP, la sécurité et le mapping d’exception sont branchés.

## Exercice 07 — Test contract

Écrire au moins :

1. collection publique
2. filtre `status`
3. anonyme refusé sur register
4. utilisateur connecté inscrit
5. double inscription refusée
6. organisateur crée un événement
7. utilisateur normal ne peut pas créer

Livrable : tous les tests passent sur une base de test reproductible.

## 8.9 IA : générer n’est pas valider

Démarche du cours :

1. proposer
2. vérifier dans la documentation API Platform **5**
3. tester
4. corriger ou rejeter
5. expliquer

À contrôler sur chaque proposition : opérations, `QueryParameter`, DTO, provider, processor, security, OpenAPI, statuts HTTP, groupes, permissions. Beaucoup d’exemples en ligne sont de l’API Platform 2 ou 3 (`ApiFilter` partout, autre namespace de test).

L’IA peut proposer une implémentation. Le contrat réel reste ta responsabilité.

**Checkpoint partie 8 :** `php bin/phpunit` vert sur les 7 cas, et `/api/` décrit les mêmes URLs que les tests appellent.

---

# PARTIE 9 — Qualité et mise en production

## 9.1 N+1

Une liste peut avoir l’air correcte et faire :

- 1 requête pour les events
- +1 requête category **par** event
- +1 requête venue **par** event

Outils : Profiler Symfony, logs Doctrine, pagination, groupes raisonnables.  
Ne pas embedder toutes les relations par défaut. Une IRI évite souvent ce coût ; un embed se justifie s’il est chargé en une requête (`join` / eager ciblé), pas « par magie ».

## 9.2 Ce qu’il faut mesurer

1. combien de lignes reviennent ?
2. combien de requêtes SQL ?
3. quelle taille de JSON ?
4. quels champs sont vraiment utiles ?
5. quelles relations sont chargées ?
6. les index correspondent-ils aux filtres (`status`, `startsAt`, clé étrangère catégorie) ?
7. le filtre porte-t-il sur une colonne indexée ?
8. la pagination est-elle active ?

Une API rapide n’est pas d’abord une API avec le plus de cache. C’est une API qui fait le bon travail.

## 9.3 Contrat stable

Éviter de renommer `title` en `eventTitle` sans stratégie. Les clients possibles : front web, back-office, mobile, partenaires. Une modification casse plusieurs applications.

Documente :

1. les changements
2. les dépréciations
3. la compatibilité
4. la migration

## 9.4 Versioning : nuance

N’ajoute pas `/api/v1` « parce que toutes les APIs le font ».  
D’abord **stabilise** le contrat.

Le versioning devient pertinent quand :

1. un changement est incompatible
2. plusieurs clients ne migrent pas en même temps
3. l’API est publique ou partenaire

Stratégies possibles : URL, header, media type. Le cours n’en impose pas une.

## 9.5 Debug

```bash
php bin/console debug:router
php bin/console debug:config api_platform
php bin/console debug:autowiring
php bin/console api:openapi:export
php bin/console cache:clear
php bin/phpunit
```

Regarde aussi le profiler, les logs, les requêtes Doctrine, et Swagger comparé au comportement réel. Si OpenAPI dit 200 et que le test reçoit 422, c’est le comportement qui gagne : corrige la doc ou le code, pas le test pour « faire vert ».

## 9.6 Debug challenge

On te donne :

```php
#[ApiResource]
class Event
{
    #[Groups(['read', 'write'])]
    private User $organizer;

    #[Groups(['read', 'write'])]
    private string $status;

    #[Groups(['read'])]
    private array $registrations;
}
```

Et **aucune** sécurité.

Problèmes à nommer :

- toutes les opérations CRUD sont exposées (`#[ApiResource]` nu, donc DELETE inclus)
- le client peut choisir `organizer`
- le client peut choisir `status` (il se publie tout seul)
- `registrations` peut être énorme et boucler (user, event, password)
- aucun droit
- pas de logique `publish` / `register` : le métier est absent
- le contrat public est collé à l’entité
- pas de filtres explicites
- pas de stratégie d’erreurs métier

Piste de correction (à rédiger, pas à coller aveuglément) :

- opérations listées une par une, pas de DELETE public
- `organizer` et `status` absents du groupe write
- publication et inscription = processors + use cases
- `security` / `EventVoter` sur POST et PATCH
- collection publique filtrée sur `published`
- `exception_to_status` pour les exceptions métier
- `registrations` non exposées sur l’event public ; `/me/registrations` à la place

## 9.7 Checklist avant de dire « l’API est prête »

- [ ] opérations choisies explicitement
- [ ] groupes read / write (liste vs détail)
- [ ] aucun secret exposé
- [ ] validation
- [ ] pagination
- [ ] filtres modernes (`QueryParameter`)
- [ ] sécurité par opération
- [ ] voters réutilisés
- [ ] actions métier via processors
- [ ] providers seulement s’ils répondent à un besoin
- [ ] DTO quand le contrat diffère du modèle
- [ ] erreurs métier mappées (`App\Exception\...`)
- [ ] JWT si les clients ne sont pas le site à session
- [ ] OpenAPI aligné sur le comportement
- [ ] tests API verts
- [ ] README (install, `.env`, clés JWT, fixtures, `php bin/phpunit`)
- [ ] consommable par plusieurs clients sans connaître Twig

## 9.8 Architecture finale

```
INTERFACE
  Web Twig (controllers)
  API Platform (providers / processors)

MÉTIER
  Use cases
  Entités / policies

INFRASTRUCTURE
  Repositories
  PostgreSQL

TRANSVERSE
  Security, Voters, Validator, Tests
```

---

## Ordre de travail recommandé

Tu n’es pas au slide 1 : API Platform et trois ressources sont déjà là. Enchaîne comme ça.

1. Retirer le conflit `ApiEventController` / routes API Platform
2. Exercice 01 : Event, Category, Venue en lecture seule côté opérations publiques ; pas de DELETE
3. Exercice 02 : `event:list`, `event:detail`, `event:write` ; aucun secret User
4. Exercice 03 : les 5 filtres + pagination ; 5 URLs testées dans `/api/`
5. Exercice 04 : sécurité par opération, réutiliser `EventVoter`
6. Exercice 05 : `POST /api/events/{id}/register` puis `publish`, processors minces, `exception_to_status` sur `App\Exception`
7. Partie 6 : `GET /api/me/registrations` (provider + DTO), pas un filtre `user=` libre
8. Exercice 06 : JWT, 401 vs 403
9. Exercice 07 : `ApiTestCase`, les 7 cas, base de test reproductible
10. Debug challenge + checklist + README

Annulation (`POST /api/events/{id}/cancel`) : même schéma que register, en appelant `CancelRegistration`. Le support insiste d’abord sur publish ; fais cancel dès que register est vert, pour ne pas laisser le site et l’API diverger.

---

## Comment avancer si un slide est flou

1. Faire **une** opération (une route, un groupe, un test)
2. La voir dans `/api/` **et** l’appeler (curl, Swagger ou PHPUnit)
3. Lire la doc API Platform 5 du sujet, pas un tuto API Platform 2
4. Si une slide cite `App\Domain\Exception`, remplace par `App\Exception`
5. Si tu utilises une IA : proposer → vérifier la doc 5 → tester → corriger. Tu restes responsable du contrat

API Platform automatise l’infrastructure API.  
Le métier reste ta responsabilité.

Exposer. Sécuriser. Documenter. Tester.

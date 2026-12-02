# EEMI Events — Cours pas à pas (à partir de la partie 2)

Guide pratique du fil rouge **EEMI Events** (module Symfony 7.4 LTS).  
Objectif : te dire **quoi faire**, **dans quel ordre**, et **pourquoi**, sans le jargon des slides.

> Tu as déjà fait la **partie 1** (projet créé, serveur, cycle HTTP).  
> Ton code actuel : 3 controllers qui renvoient du HTML brut. On reprend **au début de la partie 2**.

---

## 0. C’est quoi le projet ?

**EEMI Events** est une plateforme de gestion d’événements. On n’invente pas un nouveau sujet : on **implémente** l’architecture déjà conçue dans le module Architecture logicielle.

### Acteurs

| Rôle | Ce qu’il peut faire |
|---|---|
| **Visiteur** | Consulter / chercher des événements (pas connecté) |
| **Utilisateur** (`ROLE_USER`) | S’inscrire, annuler, voir ses inscriptions |
| **Organisateur** (`ROLE_ORGANIZER`) | Créer / modifier / publier **ses** événements |
| **Admin** (`ROLE_ADMIN`) | Administrer toute la plateforme |

### Fonctionnalités à livrer

1. Consulter des événements
2. Rechercher / filtrer
3. Créer et gérer un événement (organisateur)
4. S’inscrire
5. Annuler une inscription
6. Consulter ses inscriptions
7. Administrer la plateforme

### Idée centrale du cours (à retenir pour tout le projet)

```
Navigateur → public/index.php → Kernel → Router → Controller
                                              ↓
                                    Service métier (use case)
                                              ↓
                                    Repository → PostgreSQL
                                              ↓
                                         Response (Twig ou JSON)
```

Le **controller orchestre**. Il ne contient **pas** les règles métier (places restantes, deadline, déjà inscrit, etc.).

---

## Où tu en es maintenant

### Déjà fait (partie 1 + début partie 2)

- Projet Symfony 7.4 `webapp` : `eemi-events`
- `HomeController` → `GET /` (`app_home`)
- `EventController` → `GET /events` (`app_event_index`)
- `DashboardController` → `GET /dashboard` (`app_dashboard`)

### Pas encore fait

- Route dynamique `/events/{slug}`
- Route `/organizer/events`
- Vues Twig (layout + pages)
- Base PostgreSQL + entités Doctrine
- Formulaires, security, services, tests, API

### Petit bug à corriger tout de suite

Dans `EventController.php` et `DashboardController.php`, l’import est mal écrit (minuscules) :

```php
// Mauvais
use symfony\component\HttpFoundation\Response;

// Bon
use Symfony\Component\HttpFoundation\Response;
```

PHP est sensible à la casse des namespaces. Ça peut marcher sur Windows et casser ailleurs.

---

## Commandes de survie (à garder sous la main)

```bash
# serveur
symfony serve -d
symfony open:local
symfony server:stop

# voir les routes
php bin/console debug:router
php bin/console debug:router app_event_show

# base de données
php bin/console doctrine:database:create
php bin/console make:entity
php bin/console make:migration
php bin/console doctrine:migrations:migrate
php bin/console doctrine:schema:validate
php bin/console doctrine:fixtures:load

# security / code
php bin/console make:user
php bin/console make:voter
php bin/console debug:autowiring
php bin/console cache:clear

# tests
php bin/phpunit
```

Docs officielles Symfony 7.4 : [https://symfony.com/doc/7.4/](https://symfony.com/doc/7.4/)

---

# PARTIE 2 — Routing & Twig

**But :** des URLs propres + des pages HTML réelles (plus de `new Response('<h1>...')`).

## 2.1 Comment une route fonctionne

Une route = **URL + nom + méthode HTTP + action PHP**.

```php
#[Route('/events', name: 'app_event_index', methods: ['GET'])]
public function index(): Response
```

- `'/events'` : ce que tape l’utilisateur
- `name: 'app_event_index'` : identifiant interne (pour `path()` dans Twig, les redirects, etc.)
- `methods: ['GET']` : on n’accepte que GET. Un POST sur cette URL = 405.

**Règle de nommage :** `app_` + ressource + action  
Exemples : `app_home`, `app_event_show`, `app_event_new`, `app_dashboard`.

On utilise des **attributs PHP** `#[Route(...)]`, pas les anciennes annotations `@Route`.

## 2.2 Terminer l’exercice 01 — les 4 routes

Créer **sans générateur** (`make:controller` interdit pour cet exo). Chaque action doit renvoyer une vraie `Response`.

| URL | Nom suggéré | Controller |
|---|---|---|
| `GET /events` | `app_event_index` | déjà fait |
| `GET /events/{slug}` | `app_event_show` | **à ajouter** |
| `GET /dashboard` | `app_dashboard` | déjà fait |
| `GET /organizer/events` | `app_organizer_event_index` | **à créer** |

### Étape A — page détail par slug

Dans `src/Controller/EventController.php`, ajoute :

```php
#[Route('/events/{slug}', name: 'app_event_show', methods: ['GET'])]
public function show(string $slug): Response
{
    return new Response(sprintf(
        '<h1>Événement : %s</h1>',
        htmlspecialchars($slug)
    ));
}
```

`{slug}` est un **paramètre dynamique**.  
`/events/symfony-live` → `$slug = 'symfony-live'`.

Plus tard, on chargera l’événement en base grâce à ce slug. Pour l’instant, on affiche juste le paramètre.

### Étape B — contrainte (optionnel mais pédagogique)

Si tu veux une route par id numérique **en plus** (pas obligatoire pour l’exo) :

```php
#[Route(
    '/events/{id}',
    name: 'app_event_show_by_id',
    requirements: ['id' => '\d+'],
    methods: ['GET']
)]
public function showById(int $id): Response
{
    return new Response('Événement n°'.$id);
}
```

- `/events/12` → match
- `/events/test` → ne match **pas** cette route (le `slug` pourra la prendre)

Une route est aussi un **contrat d’entrée**.

### Étape C — espace organisateur

Crée `src/Controller/OrganizerEventController.php` :

```php
<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class OrganizerEventController extends AbstractController
{
    #[Route('/organizer/events', name: 'app_organizer_event_index', methods: ['GET'])]
    public function index(): Response
    {
        return new Response('<h2>Mes événements</h2>');
    }
}
```

### Étape D — vérifier

```bash
php bin/console debug:router
php bin/console debug:router | findstr app_event
```

Ouvre dans le navigateur :

- http://127.0.0.1:8000/
- http://127.0.0.1:8000/events
- http://127.0.0.1:8000/events/symfony-live
- http://127.0.0.1:8000/dashboard
- http://127.0.0.1:8000/organizer/events

**Checkpoint exercice 01 :** les 4 URLs répondent, les noms de routes sont cohérents, les méthodes HTTP sont explicites.

---

## 2.3 Passer à Twig (le HTML du projet)

`new Response('<h1>...')` c’était pour comprendre le routing.  
Maintenant, le controller **rend un template**.

### Étape A — HomeController

```php
#[Route('/', name: 'app_home', methods: ['GET'])]
public function index(): Response
{
    return $this->render('home/index.html.twig', [
        'projectName' => 'EEMI Events',
    ]);
}
```

`$this->render()` :

1. charge le fichier Twig
2. y injecte les variables (`projectName`)
3. renvoie une `Response` HTML

### Étape B — layout commun

Modifie `templates/base.html.twig` pour avoir un vrai squelette (garde les blocs `stylesheets` / `javascripts` générés par Symfony) :

```twig
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{% block title %}EEMI Events{% endblock %}</title>
    {% block stylesheets %}{% endblock %}
    {% block javascripts %}
        {% block importmap %}{{ importmap('app') }}{% endblock %}
    {% endblock %}
</head>
<body>
    <header>
        <a href="{{ path('app_home') }}">EEMI Events</a>
        <nav>
            <a href="{{ path('app_event_index') }}">Événements</a>
            <a href="{{ path('app_dashboard') }}">Dashboard</a>
        </nav>
    </header>
    <main>
        {% for message in app.flashes('success') %}
            <p>{{ message }}</p>
        {% endfor %}
        {% for message in app.flashes('error') %}
            <p>{{ message }}</p>
        {% endfor %}
        {% block body %}{% endblock %}
    </main>
</body>
</html>
```

`path('app_home')` génère l’URL à partir du **nom** de route. Si tu changes l’URL demain, les liens suivent.

### Étape C — pages enfants

Crée `templates/home/index.html.twig` :

```twig
{% extends 'base.html.twig' %}

{% block title %}Accueil · EEMI Events{% endblock %}

{% block body %}
    <h1>{{ projectName }}</h1>
    <p>Découvrez les prochains événements.</p>
{% endblock %}
```

La page **n’écrit que ses blocs**. Le header / footer viennent du layout.

Même schéma pour les 4 autres pages : template Twig + `$this->render()` dans le controller.  
Pour l’instant on n’a pas encore Doctrine : la liste utilise de **faux** événements (tableaux PHP).

#### Liste — `templates/event/index.html.twig`

```twig
{% extends 'base.html.twig' %}

{% block title %}Événements · EEMI Events{% endblock %}

{% block body %}
    <h1>Événements</h1>

    {% for event in events %}
        <article>
            <h2>{{ event.title }}</h2>
            <a href="{{ path('app_event_show', { slug: event.slug }) }}">Voir</a>
        </article>
    {% else %}
        <p>Aucun événement.</p>
    {% endfor %}
{% endblock %}
```

Dans `src/Controller/EventController.php` :

```php
#[Route('/events', name: 'app_event_index', methods: ['GET'])]
public function index(): Response
{
    // Faux événements le temps d'apprendre Twig (Doctrine viendra en partie 3)
    $events = [
        ['title' => 'Symfony Live', 'slug' => 'symfony-live'],
        ['title' => 'PHP Meetup', 'slug' => 'php-meetup'],
    ];

    return $this->render('event/index.html.twig', [
        'events' => $events,
    ]);
}
```

`path('app_event_show', { slug: event.slug })` génère `/events/symfony-live`.

#### Détail — `templates/event/show.html.twig`

Le `{slug}` de l’URL est passé au template. On n’affiche que ça pour le moment.

```twig
{% extends 'base.html.twig' %}

{% block title %}{{ slug }} · EEMI Events{% endblock %}

{% block body %}
    <h1>Événement : {{ slug }}</h1>
    <p>Le détail viendra de la base de données plus tard.</p>
    <p>
        <a href="{{ path('app_event_index') }}">Retour à la liste</a>
    </p>
{% endblock %}
```

Toujours dans `EventController.php` :

```php
#[Route('/events/{slug}', name: 'app_event_show', methods: ['GET'])]
public function show(string $slug): Response
{
    return $this->render('event/show.html.twig', [
        'slug' => $slug,
    ]);
}
```

#### Dashboard — `templates/dashboard/index.html.twig`

Pas de variable à passer pour l’instant.

```twig
{% extends 'base.html.twig' %}

{% block title %}Dashboard · EEMI Events{% endblock %}

{% block body %}
    <h1>Dashboard</h1>
    <p>Ici, un utilisateur connecté verra plus tard ses inscriptions.</p>
{% endblock %}
```

Dans `src/Controller/DashboardController.php` :

```php
#[Route('/dashboard', name: 'app_dashboard', methods: ['GET'])]
public function index(): Response
{
    return $this->render('dashboard/index.html.twig');
}
```

#### Organisateur — `templates/organizer/event/index.html.twig`

Le dossier `organizer/event/` reflète l’URL `/organizer/events`.

```twig
{% extends 'base.html.twig' %}

{% block title %}Mes événements · EEMI Events{% endblock %}

{% block body %}
    <h1>Mes événements</h1>
    <p>Ici, un organisateur gérera plus tard ses événements.</p>
{% endblock %}
```

Dans `src/Controller/OrganizerEventController.php` :

```php
#[Route('/organizer/events', name: 'app_organizer_event_index', methods: ['GET'])]
public function index(): Response
{
    return $this->render('organizer/event/index.html.twig');
}
```

#### À tester

- http://127.0.0.1:8000/events
- http://127.0.0.1:8000/events/symfony-live
- http://127.0.0.1:8000/dashboard
- http://127.0.0.1:8000/organizer/events

Si le header du layout s’affiche sur chaque page, et qu’il n’y a plus de `new Response('<h1>...')`, l’étape Twig est bonne.

### Étape D — syntaxe Twig à connaître

```twig
{{ event.title }}          {# afficher une variable (échappée, donc sûr) #}

{% if event.isPublished %}
    <span>Publié</span>
{% endif %}

{% for event in events %}
    <article>{{ event.title }}</article>
{% else %}
    <p>Aucun événement.</p>
{% endfor %}

<a href="{{ path('app_event_show', { slug: event.slug }) }}">Voir</a>
```

### Règle Twig (très importante)

**Twig n’est pas le métier.**

Mauvais : calculer dans le template « est-ce que je peux m’inscrire ? » avec capacité + date + user.

Bon : le PHP calcule `$canRegister`, Twig affiche juste :

```twig
{% if canRegister %}
    <form method="post" action="{{ path('app_event_register', { id: event.id }) }}">
        <button>S'inscrire</button>
    </form>
{% endif %}
```

Et **même si le bouton est caché**, le serveur revérifie toujours la règle (quelqu’un peut POST à la main).

**Checkpoint partie 2 :** toutes les pages étendent `base.html.twig`, les liens `path()` marchent, plus de HTML dans les controllers.

---

# PARTIE 3 — Doctrine & PostgreSQL

**But :** stocker le métier en base, pas dans des tableaux PHP.

## 3.1 Brancher PostgreSQL

1. Installe / lance PostgreSQL 15+.
2. Crée un fichier **`.env.local`** (non commité) :

```dotenv
DATABASE_URL="postgresql://eemi:eemi@127.0.0.1:5432/eemi_events?serverVersion=16&charset=utf8"
```

Adapte user / mot de passe / `serverVersion` à **ta** version (`psql -V`).

3. Crée la base et teste :

```bash
php bin/console doctrine:database:create
php bin/console dbal:run-sql "SELECT 1"
```

> `doctrine:query:sql` n’existe plus avec DoctrineBundle 3 / Symfony 7.4. L’équivalent est `dbal:run-sql`. Ne réponds **pas** `yes` à la suggestion `doctrine:query:dql` : le DQL n’est pas du SQL, et sans entité ça échouera.

Doctrine est déjà dans le projet (`--webapp`). Maker aussi.

## 3.2 Le modèle à implémenter

```
Category 1 ────── * Event * ────── 1 Venue
                      *
                      | organizer
                      1
                     User
                      1
                      *
                 Registration
                      *
                      |
                      1
                    Event
```

| Entité | Rôle |
|---|---|
| `Category` | Catégorie (Tech, Design…) |
| `Venue` | Lieu (EEMI Paris, ville…) |
| `Event` | L’événement |
| `User` | Compte (visiteur connecté, orga, admin) |
| `Registration` | Inscription **avec son propre métier** (statut, dates) |

**Pourquoi `Registration` n’est pas un simple ManyToMany ?**  
Parce qu’une inscription a un statut, une date, une annulation, des règles. Dès qu’une relation a ses propres données, elle devient une entité.

## 3.3 Créer Event

```bash
php bin/console make:entity Event
```

Le générateur n’est **pas** le code final. Tu relis et tu ajustes.

Champs attendus pour `Event` :

| Champ | Type | Notes |
|---|---|---|
| `title` | string 150 | |
| `slug` | string 180 | **unique** |
| `description` | text | |
| `startsAt` | datetime_immutable | |
| `endsAt` | datetime_immutable | |
| `capacity` | integer | défaut 1 |
| `status` | string 30 | ex. `draft` / `published` |
| `createdAt` | datetime_immutable | |
| `registrationDeadline` | datetime_immutable | ajouté en partie 4, tu peux le mettre maintenant |

Constructeur : initialise les dates pour éviter les propriétés non initialisées.

```php
public function __construct()
{
    $this->createdAt = new \DateTimeImmutable();
    $this->startsAt = new \DateTimeImmutable('+1 day');
    $this->endsAt = new \DateTimeImmutable('+1 day +2 hours');
    $this->registrations = new ArrayCollection();
}
```

Préfère **`DateTimeImmutable`** : moins d’effets de bord, tests plus simples.

Mapping type (idée, pas à copier aveuglément) :

```php
#[ORM\Entity(repositoryClass: EventRepository::class)]
#[ORM\Table(name: 'event')]
class Event
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 150)]
    private string $title = '';

    #[ORM\Column(length: 180, unique: true)]
    private string $slug = '';

    // ...
}
```

## 3.4 Migrations

Après **chaque** changement de mapping :

```bash
php bin/console make:migration
```

**Lis le fichier** dans `migrations/` (c’est du code, pas de la magie).  
Puis :

```bash
php bin/console doctrine:migrations:migrate
php bin/console doctrine:migrations:status
```

## 3.5 Les relations

### Category → Event (1-n)

Dans `Event` (côté qui porte la **clé étrangère**) :

```php
#[ORM\ManyToOne(inversedBy: 'events')]
#[ORM\JoinColumn(nullable: false)]
private ?Category $category = null;
```

Dans `Category` :

```php
#[ORM\OneToMany(mappedBy: 'category', targetEntity: Event::class)]
private Collection $events;
```

`ManyToOne` = la FK. Ne stocke **pas** `private int $categoryId`.

### Venue → Event

Même schéma : `Event.venue` ManyToOne obligatoire.

### Organizer → Event

```php
// Event
#[ORM\ManyToOne(inversedBy: 'organizedEvents')]
#[ORM\JoinColumn(nullable: false)]
private ?User $organizer = null;

// User
#[ORM\OneToMany(mappedBy: 'organizer', targetEntity: Event::class)]
private Collection $organizedEvents;
```

`User` sera généré proprement en partie 6 avec `make:user`. En pratique, **crée-le dès maintenant** (`make:user`, identifiant = email, stockage Doctrine) pour que les relations compilent. La partie 6 ajoutera login / register / rôles.

### Registration

Champs minimums :

- `status` (ex. `confirmed` / `cancelled`)
- `createdAt`
- `cancelledAt` (nullable)
- `user` ManyToOne obligatoire
- `event` ManyToOne obligatoire

**Double inscription interdite en base :**

```php
#[ORM\UniqueConstraint(
    name: 'uniq_registration_user_event',
    columns: ['user_id', 'event_id']
)]
```

Tu auras **aussi** une vérif métier (message clair). Les deux niveaux sont complémentaires :

- métier = UX
- contrainte DB = filet de sécurité (concurrence)

## 3.6 Exercice 02 — modèle Doctrine

Créer `Category`, `Venue`, `Registration` (+ `User` et `Event`) avec au minimum :

- `Category.name` unique
- `Venue.name` et `Venue.city` required
- `Registration` unique `(user, event)`
- `Event.category`, `Event.venue`, `Event.organizer` required

Puis :

```bash
php bin/console make:migration
php bin/console doctrine:migrations:migrate
php bin/console doctrine:schema:validate
```

**Livrable :** le schéma DB correspond au diagramme.

## 3.7 Fixtures (données de démo)

```bash
composer require --dev orm-fixtures
php bin/console make:fixtures AppFixtures
php bin/console doctrine:fixtures:load
```

`fixtures:load` **vide** la base par défaut. Pour ajouter sans tout casser : `--append`.

Jeux minimum à créer :

- Category `Tech`
- Venue `EEMI Paris` / `Paris`
- User organisateur + user normal + admin (avec mots de passe hashés)
- Event `Symfony Live`, slug `symfony-live`, capacity 80, status `published`

Ordre : persist category / venue / users **avant** l’event (FK).

## 3.8 Repository : les requêtes vivent ici

Le controller ne fait **pas** de QueryBuilder long.

Dans `EventRepository` :

```php
public function findUpcomingPublished(int $limit = 20): array
{
    return $this->createQueryBuilder('e')
        ->andWhere('e.status = :status')
        ->andWhere('e.startsAt >= :now')
        ->setParameter('status', 'published')
        ->setParameter('now', new \DateTimeImmutable())
        ->orderBy('e.startsAt', 'ASC')
        ->setMaxResults($limit)
        ->getQuery()
        ->getResult();
}
```

Controller :

```php
$events = $eventRepository->findUpcomingPublished();
```

**Ne fais jamais** `$eventRepository->findAll()` sur une table qui peut grandir. Pagination simple côté repository suffit pour le fil rouge.

## 3.9 Afficher un Event depuis l’URL (MapEntity)

Symfony peut charger l’entité tout seul. Pour un **slug** :

```php
use Symfony\Bridge\Doctrine\Attribute\MapEntity;

#[Route('/events/{slug}', name: 'app_event_show', methods: ['GET'])]
public function show(
    #[MapEntity(mapping: ['slug' => 'slug'])]
    Event $event
): Response {
    return $this->render('event/show.html.twig', [
        'event' => $event,
    ]);
}
```

Si le slug n’existe pas → **404 automatique**. Plus de `findOneBy` + `if null` dans le controller.

**Checkpoint partie 3 :** `schema:validate` OK, fixtures chargeables, `/events` liste les vrais événements, `/events/symfony-live` affiche le détail.

---

# PARTIE 4 — Forms & validation

**But :** l’organisateur crée un événement via un formulaire **validé côté serveur**.

## 4.1 Générer le form

```bash
php bin/console make:form EventType Event
```

Champs utiles (pas le slug ni l’organizer dans le form public) :

- `title`, `description`, `startsAt`, `endsAt`, `capacity`
- `category`, `venue`
- plus tard `registrationDeadline`

Le slug : génère-le en PHP (à partir du titre) dans le controller ou un service, pour éviter les fautes de frappe.

## 4.2 Traiter le formulaire

Route : `GET|POST /organizer/events/new` → `app_event_new`

Logique :

1. `new Event()`
2. `createForm(EventType::class, $event)`
3. `handleRequest($request)`
4. Si soumis **et** valide :
   - `setOrganizer($this->getUser())`
   - générer le slug
   - `persist` + `flush`
   - flash success
   - redirect vers `app_event_show`
5. Sinon, afficher le form (y compris avec les erreurs)

Twig :

```twig
{{ form_start(form) }}
    {{ form_row(form.title) }}
    {{ form_row(form.description) }}
    {{ form_row(form.startsAt) }}
    {{ form_row(form.endsAt) }}
    {{ form_row(form.capacity) }}
    {{ form_row(form.category) }}
    {{ form_row(form.venue) }}
    <button type="submit">Créer</button>
{{ form_end(form) }}
```

En `dev`, utilise la **barre Symfony Profiler** (bas de page) si le form « ne fait rien ».

## 4.3 Validation sur l’entité

La validation HTML du navigateur **n’est pas** la validation métier.

Sur `Event` :

```php
use Symfony\Component\Validator\Constraints as Assert;

#[Assert\NotBlank]
#[Assert\Length(min: 3, max: 150)]
private string $title = '';

#[Assert\NotBlank]
#[Assert\Length(min: 20)]
private string $description = '';

#[Assert\Positive]
private int $capacity = 1;
```

Règle **cross-field** (fin après début) :

```php
#[Assert\Callback]
public function validateDates(ExecutionContextInterface $context): void
{
    if ($this->endsAt <= $this->startsAt) {
        $context
            ->buildViolation('La date de fin doit être après le début.')
            ->atPath('endsAt')
            ->addViolation();
    }
}
```

Les règles métier **réutilisées** (inscription ouverte, etc.) iront plutôt dans l’entité / un service, pas empilées en callbacks.

## 4.4 Exercice 03 — `registrationDeadline`

1. Ajouter le champ sur `Event` (datetime_immutable, obligatoire)
2. Migration
3. L’afficher dans `EventType`
4. Valider : **deadline avant `startsAt`**, erreur lisible
5. Vérifier dans Twig
6. Test manuel : form invalide → message ; form valide → event créé

Bonus : un test unitaire/fonctionnel de cette validation.

**Checkpoint partie 4 :** un organisateur (même temporairement en dur si login pas prêt) peut créer un event valide, et un event invalide est refusé.

---

# PARTIE 5 — Services & métier

**But :** sortir les règles d’inscription du controller.

## 5.1 Le problème du « gros controller »

Un `register()` qui vérifie le statut, la date, la capacité, le doublon, persist, flush, notifie = **5 responsabilités**. Intenable à tester.

## 5.2 Règles dans l’entité Event

Ce qui ne dépend **que** de l’Event lui-même :

```php
public function hasAvailableSeats(): bool
{
    return $this->registrations->count() < $this->capacity;
}

public function isPast(): bool
{
    return $this->startsAt <= new \DateTimeImmutable();
}

public function isRegistrationOpen(): bool
{
    return $this->status === 'published'
        && !$this->isPast()
        && $this->hasAvailableSeats();
}
```

Ce qui a besoin de la DB (déjà inscrit ?) → repository / service.

## 5.3 Use case `RegisterToEvent`

Crée `src/Application/RegisterToEvent.php` (ou `src/Service/`, l’idée compte plus que le dossier).

```php
final class RegisterToEvent
{
    public function __construct(
        private RegistrationRepository $registrations,
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function __invoke(User $user, Event $event): Registration
    {
        if (!$event->isRegistrationOpen()) {
            throw new EventRegistrationClosed('Les inscriptions sont fermées.');
        }

        if ($this->registrations->existsFor($user, $event)) {
            throw new AlreadyRegistered('Vous êtes déjà inscrit.');
        }

        $registration = new Registration(user: $user, event: $event);
        $this->entityManager->persist($registration);
        $this->entityManager->flush();

        return $registration;
    }
}
```

Exceptions métier = classes simples qui étendent `DomainException` :

- `EventRegistrationClosed`
- `AlreadyRegistered`
- plus tard `RegistrationDeadlinePassed`, etc.

**Aucun HTTP** dans ce fichier (pas de `Response`, pas de `Request`). C’est ça qui le rend testable et réutilisable par l’API (partie 8).

Ajoute `existsFor(User, Event): bool` dans `RegistrationRepository`.

La contrainte unique DB reste **indispensable**.

## 5.4 Controller mince

```php
#[Route('/events/{id}/register', name: 'app_event_register', methods: ['POST'])]
public function register(Event $event, RegisterToEvent $registerToEvent): Response
{
    $user = $this->getUser();
    if (!$user instanceof User) {
        throw $this->createAccessDeniedException();
    }

    try {
        $registerToEvent($user, $event);
        $this->addFlash('success', 'Inscription confirmée.');
    } catch (\DomainException $exception) {
        $this->addFlash('error', $exception->getMessage());
    }

    return $this->redirectToRoute('app_event_show', [
        'slug' => $event->getSlug(),
    ]);
}
```

Le controller :

- vérifie l’auth
- appelle le métier
- transforme le résultat en flash + redirect

Symfony **autowire** `RegisterToEvent` tout seul (`config/services.yaml` a déjà `autowire: true`). Pas besoin de `public: true`.

```bash
php bin/console debug:autowiring
php bin/console debug:container RegisterToEvent
```

**Checkpoint partie 5 :** inscription via POST, messages d’erreur métier, logique absente du controller.

---

# PARTIE 6 — Security & Voters

**But :** login réel + droits par rôle **et** par ressource (cet event est-il à moi ?).

## 6.1 User, inscription, login

Si `User` n’existe pas encore :

```bash
php bin/console make:user
```

Choix typiques : Doctrine, identifiant = **email**.

Puis :

```bash
php bin/console make:registration-form
php bin/console make:security:form-login
```

Ça génère register / login / logout. Relis le code généré.

### Mot de passe

```yaml
# config/packages/security.yaml
password_hashers:
    Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface:
        algorithm: auto
```

Toujours `hashPassword()`. Jamais le mot de passe en clair. Jamais loggé.

## 6.2 Rôles

Hiérarchie :

```yaml
security:
    role_hierarchy:
        ROLE_ADMIN:
            - ROLE_ORGANIZER
            - ROLE_USER
        ROLE_ORGANIZER:
            - ROLE_USER
```

- `ROLE_USER` : s’inscrire
- `ROLE_ORGANIZER` : espace `/organizer`
- `ROLE_ADMIN` : tout + `/admin`

Protection **par URL** :

```yaml
access_control:
    - { path: ^/organizer, roles: ROLE_ORGANIZER }
    - { path: ^/admin, roles: ROLE_ADMIN }
```

Ça ne répond **pas** à : « cet organisateur peut-il modifier **cet** événement ? ». Pour ça → **Voter**.

## 6.3 Voter `EVENT_EDIT`

```bash
php bin/console make:voter EventVoter
```

Attributs à prévoir (exercice 04) :

- `EVENT_EDIT`
- `EVENT_DELETE`
- `EVENT_PUBLISH`

Règles :

| Acteur | Droit |
|---|---|
| Organisateur | uniquement **ses** events (`event.organizer === user`) |
| Admin | tous |
| User normal | aucun |

Dans le controller :

```php
$this->denyAccessUnlessGranted(EventVoter::EDIT, $event);
```

Dans Twig (UX seulement) :

```twig
{% if is_granted('EVENT_EDIT', event) %}
    <a href="{{ path('app_event_edit', { id: event.id }) }}">Modifier</a>
{% endif %}
```

Cacher le bouton ≠ sécuriser. Le `denyAccessUnlessGranted` est obligatoire.

## 6.4 CSRF sur les actions destructives

Ne **jamais** supprimer en GET.

```twig
<form method="post" action="{{ path('app_event_delete', { id: event.id }) }}">
    <input type="hidden" name="_token" value="{{ csrf_token('delete' ~ event.id) }}">
    <button>Supprimer</button>
</form>
```

```php
if (!$this->isCsrfTokenValid('delete'.$event->getId(), $request->request->get('_token'))) {
    throw $this->createAccessDeniedException();
}
```

## 6.5 Exercice 04

- Implémenter `EVENT_EDIT`, `EVENT_DELETE`, `EVENT_PUBLISH`
- 3 comptes en fixtures : user, organizer A, organizer B, admin
- Tester à la main : A édite son event OK ; A édite l’event de B KO ; admin OK ; user KO
- Bonus : test fonctionnel `EVENT_EDIT`

**Checkpoint partie 6 :** register/login/logout, `/organizer` protégé, voter testé avec 3 profils.

---

# PARTIE 7 — Robustesse & tests

**But :** l’annulation est un vrai métier, et les règles critiques sont testées.

## 7.1 Annuler une inscription = use case

Ne pas se contenter de `DELETE /registration/42`.

Crée `CancelRegistration` avec des règles du type :

1. uniquement **sa** propre inscription
2. pas après la `registrationDeadline`
3. on **garde** l’historique (`status = cancelled`, `cancelledAt = now`) au lieu de supprimer la ligne
4. ça libère une place (`hasAvailableSeats()` redevient vrai)
5. (optionnel) notifier

Soft delete **seulement** pour Registration. Pas besoin de le généraliser à toutes les entités.

## 7.2 Transactions & concurrence

Si plusieurs écritures doivent réussir ensemble :

```php
$entityManager->wrapInTransaction(function () use ($user, $event): void {
    // opérations atomiques
});
```

Cas classique : **dernière place**. Deux requêtes lisent `capacity - inscriptions = 1` et les deux inscrivent.

Une `if` PHP ne suffit pas. Filets :

- contrainte / vérif DB
- transaction
- éventuellement verrou pessimiste

Pour le cours : **identifier le risque** et le traiter au bon endroit (métier + DB).

## 7.3 Logs

```php
$this->logger->info('Event published', ['eventId' => $event->getId()]);
```

Ne jamais logger mots de passe, tokens, données sensibles.

## 7.4 Tests

Le test-pack est déjà dans le projet.

```bash
php bin/phpunit
php bin/phpunit tests/Domain/EventTest.php
php bin/phpunit --filter registration
```

### Test unitaire (pas de DB, rapide)

Exemple : un event passé n’est pas ouvert.

```php
final class EventTest extends TestCase
{
    public function testPastEventIsNotOpenForRegistration(): void
    {
        $event = (new Event())
            ->setStatus('published')
            ->setCapacity(100)
            ->setStartsAt(new \DateTimeImmutable('-1 hour'))
            ->setEndsAt(new \DateTimeImmutable('+1 hour'));

        self::assertFalse($event->isRegistrationOpen());
    }
}
```

### Test fonctionnel (kernel HTTP)

```php
$client = static::createClient();
$client->request('GET', '/events');
self::assertResponseIsSuccessful();
```

Page protégée :

```php
$client->request('GET', '/organizer/events');
self::assertResponseRedirects('/login');
```

Pour un user connecté : `$client->loginUser($user);` (ne pas passer par le form login à chaque test).

## 7.5 Tests obligatoires du fil rouge

À avoir **au minimum** :

- [ ] un user peut s’inscrire
- [ ] un user ne peut pas s’inscrire deux fois
- [ ] un user ne peut pas s’inscrire à un event **complet**
- [ ] un user ne peut pas s’inscrire à un event **passé**
- [ ] un organizer peut éditer **son** event
- [ ] un organizer **ne peut pas** éditer celui d’un autre
- [ ] un admin peut éditer n’importe quel event
- [ ] un user peut annuler **avant** la deadline

Teste les règles qui coûteraient le plus cher si elles étaient fausses.

## 7.6 Exercice 05 — debug challenge

On te donne ce controller pourri. Trouve **au moins 8 problèmes**, puis refactorise (idéalement vers `RegisterToEvent`).

Pistes (le cours les liste) :

1. pas de `methods: ['POST']` → CSRF / GET possible
2. pas d’auth (`getUser()` peut être null)
3. pas de voter / ownership
4. pas de protection double inscription
5. pas de check statut published
6. pas de check event passé / deadline
7. métier dans le controller
8. pas de gestion d’erreur (flash / exception)
9. concurrence (dernière place)
10. redirect vers `id` alors que show est en `slug`

**Checkpoint partie 7 :** `php bin/phpunit` vert sur les 8 cas critiques.

---

# PARTIE 8 — REST manuel (avant API Platform)

**But :** comprendre ce qu’une API fait, à la main, pour que API Platform ait du sens ensuite.

Endpoints visés :

| Méthode | URL | Rôle |
|---|---|---|
| `GET` | `/api/events` | liste publiés à venir |
| `GET` | `/api/events/{id}` | détail |
| `POST` | `/api/events/{id}/registrations` | inscription |

## 8.1 Liste JSON

Ne sérialise **pas** l’entité brute : tu exposerais `organizer.password` et des boucles `event → registrations → event`.

Utilise des **serialization groups** :

```php
#[Groups(['event:read'])]
private ?int $id = null;
```

```php
return $this->json($events, context: ['groups' => ['event:read']]);
```

Contrat type :

```json
{
  "id": 42,
  "title": "Symfony Live",
  "startsAt": "2026-11-20T18:00:00+01:00",
  "venue": { "name": "EEMI Paris", "city": "Paris" }
}
```

L’API ne dépend pas de Twig. Pas de champ sensible.

## 8.2 Statuts HTTP à utiliser de façon cohérente

| Code | Quand |
|---|---|
| 200 | lecture OK |
| 201 | inscription créée |
| 400 | requête mal formée |
| 401 | pas authentifié |
| 403 | authentifié mais pas le droit |
| 404 | introuvable **ou** non publié (ne pas leak) |
| 409 | déjà inscrit (ou 422, mais **choisis et documente**) |
| 422 | validation métier |
| 500 | bug serveur |

## 8.3 POST inscription : **réutiliser** `RegisterToEvent`

Twig et API appellent le **même** métier.

```php
try {
    $registration = $registerToEvent($user, $event);
} catch (AlreadyRegistered $exception) {
    return $this->json(
        ['error' => $exception->getMessage()],
        Response::HTTP_CONFLICT
    );
}
```

## 8.4 Mini-exercice REST

Implémenter `GET /api/events/{id}` :

- 200 si trouvé **et** published
- 404 sinon
- JSON stable, pas de champ sensible
- **test fonctionnel obligatoire**
- bonus : `GET /api/events?limit=10`

**Checkpoint partie 8 :** 3 endpoints, mêmes règles métier que le site, tests 200/404/409.

---

# PARTIE 9 — Checklist avant de dire « c’est fini »

API Platform viendra **après**. Il automatise routing / serialisation / docs. Il **ne remplace pas** :

- `RegisterToEvent`
- `CancelRegistration`
- `PublishEvent` (si tu en fais un)
- `EventVoter`

Coche avant rendu :

- [ ] modèle Doctrine cohérent
- [ ] migrations relues
- [ ] fixtures utilisables (3 rôles + events)
- [ ] catalogue événements
- [ ] détail événement
- [ ] recherche / filtre (même simple : ville, catégorie, date)
- [ ] auth register / login / logout
- [ ] rôles + voters
- [ ] création / édition organisateur
- [ ] inscription
- [ ] annulation
- [ ] règles métier **hors** controllers
- [ ] validation serveur
- [ ] CSRF sur actions web
- [ ] tests critiques verts
- [ ] README (comment installer, `.env.local`, fixtures, tests)
- [ ] quelques endpoints REST manuels

---

## Ordre de travail recommandé (toi, maintenant)

Tu es à la **partie 2**. Enchaîne comme ça, sans sauter :

1. Corriger l’import `Response` (casse)
2. Finir les 4 routes + `debug:router`
3. Layout Twig + 4 pages
4. PostgreSQL + `.env.local`
5. Entités + relations + migration (`User` inclus)
6. Fixtures
7. Brancher liste / détail sur la DB (`MapEntity`)
8. Form création organisateur + validation + `registrationDeadline`
9. `make:user` / login / register si pas déjà fait
10. `RegisterToEvent` + bouton s’inscrire
11. Voters + CSRF
12. `CancelRegistration` + dashboard inscriptions
13. Les 8 tests obligatoires
14. API REST manuelle
15. README + checklist

---

## Comment avancer si un slide est flou

1. Faire **une** chose (une route, une entité, un test)
2. Vérifier dans le navigateur **ou** `bin/console` **ou** PHPUnit
3. Lire la doc 7.4 du sujet, pas un tuto Symfony 4
4. Si tu utilises une IA : proposer → vérifier la doc → tester → corriger. Tu restes responsable du code.

Le framework structure. Il ne remplace ni le métier, ni tes décisions.

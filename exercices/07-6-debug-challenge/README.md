# Exercice 05 — debug challenge (partie 7.6)

Le `register()` de production **n’a pas été modifié**.  
Tout l’exercice est isolé ici.

| Fichier | Rôle |
|---|---|
| `01-pourri.php` | Controller du slide, tel quel |
| `02-refacto-controller.php` | Controller mince après refacto |
| `src/Application/RegisterToEvent.php` | Métier (déjà en place dans l’app) |

---

## 1. Version pourrie (rappel)

```php
#[Route('/events/{id}/register')]
public function register(
    Event $event,
    EntityManagerInterface $em
): Response {
    if ($event->getRegistrations()->count() < $event->getCapacity()) {
        $registration = new Registration();
        $registration->setEvent($event);
        $registration->setUser($this->getUser());
        $em->persist($registration);
        $em->flush();
    }

    return $this->redirectToRoute('app_event_show', [
        'id' => $event->getId(),
    ]);
}
```

---

## 2. Problèmes identifiés (10, le cours en demande au moins 8)

### 1. Pas de `methods: ['POST']`

`#[Route('/events/{id}/register')]` accepte GET.  
Un prefetch, un lien, une image `<img src=".../register">` **inscrit** quelqu’un.

**Corriger :** `methods: ['POST']` + formulaire POST (et CSRF sur une action destructive ; ici l’inscription est un POST d’écriture).

### 2. Pas d’auth — `getUser()` peut être `null`

`setUser($this->getUser())` sans test. Visiteur anonyme → `null` → erreur Doctrine ou inscription fantôme.

**Corriger :**

```php
$user = $this->getUser();
if (!$user instanceof User) {
    throw $this->createAccessDeniedException();
}
```

### 3. Pas d’ownership

On ne vérifie pas que l’inscrit est **l’utilisateur connecté**.  
Ici il n’y a pas d’`userId` en request, donc le vrai trou c’est le `null` (point 2).  
Pour un event, un voter `EVENT_EDIT` n’a pas sa place à l’inscription : n’importe quel `ROLE_USER` peut s’inscrire.  
Ownership = « on inscrit `$user` connecté, pas un id venu du client ».

**Corriger :** passer uniquement `$this->getUser()` au use case, jamais un id d’URL/POST.

### 4. Pas de protection double inscription

Aucun `existsFor`, aucun catch de contrainte unique.  
Deux clics → deux lignes, ou 500 SQL sur `uniq_registration_user_event`.

**Corriger :** `existsFor($user, $event)` + contrainte unique DB (déjà en base) + `AlreadyRegistered`.

### 5. Pas de check statut `published`

Un draft peut recevoir des inscriptions.  
`count() < capacity` ne dit rien sur le statut.

**Corriger :** `$event->getStatus() !== 'published'` → inscriptions fermées.  
(Dans l’app : `isRegistrationOpen()` / check dans `RegisterToEvent`.)

### 6. Pas de check event passé / deadline

On peut s’inscrire à un event déjà commencé (et le cours vise aussi la `registrationDeadline`).

**Corriger :** `$event->isPast()` (et, côté métier inscription, rester cohérent avec la deadline si vous l’ajoutez à `isRegistrationOpen()`).

### 7. Métier dans le controller

HTTP + règles + persist + flush au même endroit.  
Intestable sans kernel, inutilisable par l’API (partie 8).

**Corriger :** extraire `RegisterToEvent`. Le controller ne fait qu’auth, flash, redirect.

### 8. Pas de gestion d’erreur

Si le `if` capacité est faux : **silence**, redirect, aucun flash.  
Si Doctrine explose : page 500.

**Corriger :** exceptions métier (`DomainException`) + `try/catch` + `addFlash`.

### 9. Concurrence (dernière place)

Deux requêtes lisent `count() === capacity - 1`, les deux passent le `if`, les deux `flush`.  
Le `if` PHP n’est pas atomique. La collection en mémoire peut être **vide / périmée**.

**Corriger :** `wrapInTransaction` + verrou pessimiste sur l’event + `countConfirmedFor()` en SQL (déjà dans `RegisterToEvent`).

### 10. Redirect vers `id` alors que show est en `slug`

```php
return $this->redirectToRoute('app_event_show', ['id' => $event->getId()]);
```

`app_event_show` attend `{slug}`. Paramètre inconnu / 404.

**Corriger :** `['slug' => $event->getSlug()]`.

---

## 3. Comment corriger (dans le controller, sans encore extraire)

Ce n’est **pas** la cible du cours (trop de métier reste dans le controller), mais ça montre chaque trou bouché :

```php
#[Route('/events/{id}/register', name: 'app_event_register', methods: ['POST'])]
public function register(Event $event, EntityManagerInterface $em): Response
{
    $user = $this->getUser();
    if (!$user instanceof User) {
        throw $this->createAccessDeniedException();
    }

    try {
        if ($event->getStatus() !== 'published' || $event->isPast()) {
            throw new \DomainException('Les inscriptions sont fermées.');
        }
        // capacité, doublon, persist... encore trop de métier ici
        $em->persist(new Registration(user: $user, event: $event));
        $em->flush();
        $this->addFlash('success', 'Inscription confirmée.');
    } catch (\DomainException $exception) {
        $this->addFlash('error', $exception->getMessage());
    }

    return $this->redirectToRoute('app_event_show', [
        'slug' => $event->getSlug(),
    ]);
}
```

Les points 7 et 9 restent : le controller est encore trop gros, et la dernière place n’est pas verrouillée.

---

## 4. Proposition de refacto (celle du cours)

**Controller mince** → voir `02-refacto-controller.php`  
(= `EventController::register()` actuel)

**Use case** → `src/Application/RegisterToEvent.php`

- `isRegistrationOpen` / statut / passé / places (`countConfirmedFor`)
- `existsFor` + contrainte unique
- `wrapInTransaction` + `PESSIMISTIC_WRITE`
- zéro HTTP (`Response`, `Request`, flash)

Le controller : auth, appel du use case, flash, redirect **slug**.

C’est déjà le code qui tourne. L’exercice sert à **justifier** pourquoi on l’a écrit comme ça, pas à le réécrire.

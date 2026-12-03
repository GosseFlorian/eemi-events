# Exercice 09 — Debug challenge (API Platform § 9.6)

On te montre une ressource `Event` « nu » avec `organizer`, `status` et `registrations` dans les groupes read/write, **sans sécurité**.

## Problèmes à repérer

- CRUD complet exposé (dont DELETE public)
- le client peut imposer `organizer` et `status`
- `registrations` peut gonfler la réponse et créer des boucles (user → event → …)
- aucun voter / droit par opération
- pas d’actions métier `register` / `publish`
- contrat public = entité Doctrine brute
- pas de filtres ni `exception_to_status`

## Ce que fait le projet EEMI Events (correction de référence)

| Problème | Correction dans ce dépôt |
|---|---|
| Opérations | `Get`, `GetCollection`, `Post`, `Patch` + `register` / `cancel` / `publish` — pas de DELETE API |
| Champs sensibles | `CreateEventInput`, `status` / `organizer` hors write |
| Inscriptions | `RegistrationView` + `GET /api/me/registrations` |
| Sécurité | JWT, `EventVoter`, extension collection `published` |
| Erreurs métier | `App\Exception\*` + `exception_to_status` |
| Perf (§ 9) | `EventRelationEagerExtension`, tests `EventApiPerformanceTest` ; revue § 9.2 (index, pagination, etc.) |

Voir aussi `COURS-PAS-A-PAS-API-PLATFORM.md` parties 4–9 et le README à la racine.
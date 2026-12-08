# Traçabilité Jira — Git

## Convention

- Clé Jira : clé du ticket Jira (exemple : `MI-9`, `MI-15`)
- Branche : `feature/MI-<us>/<description>`
- Commit : `<clé Jira>: <description de l’évolution>`
- Sous-tâche : fichier ou tâche technique liée à une Story Jira

## Matrice de traçabilité principale

| Epic Jira | Story Jira | Sous-tâches Jira | Évolution / fichier | Convention Git |
|---|---|---|---|---|
| MI-1 — Développement de la plateforme anonyme | MI-9 — US-01 Inscription | MI-21 inscription Angular, MI-22 API Laravel d’inscription | `angular-main-main/src/app/pages/register/*`, `app/Http/Controllers/Auth/RegisteredUserController.php`, `routes/api.php` | `MI-9: ajouter l'inscription anonyme` |
| MI-1 — Développement de la plateforme anonyme | MI-10 — US-02 Connexion | MI-23 interface Angular, MI-24 Sanctum | `angular-main-main/src/app/pages/login/*`, `app/Http/Controllers/Auth/AuthenticatedSessionController.php`, `routes/api.php` | `MI-10: connecter l'utilisateur avec Sanctum` |
| MI-1 — Développement de la plateforme anonyme | MI-11 — US-03 Publier/commenter | MI-25 formulaire Angular, MI-26 endpoints Laravel | `angular-main-main/src/app/components/post-form/*`, `app/Http/Controllers/PostController.php`, `app/Http/Controllers/CommentaireController.php` | `MI-11: ajouter publication et commentaire` |
| MI-2 — Gestion de la modération humaine | MI-12 — US-04 Contenus signalés | MI-27/MI-28 affichage modérateur | `angular-main-main/src/app/pages/postes-m/*`, `PostController`, `CommentaireController` | `MI-12: afficher les contenus signales` |
| MI-2 — Gestion de la modération humaine | MI-13 — US-05 Masquer/supprimer | MI-29/MI-30 modération | `PostController::toggleHide`, `PostController::destroy`, `CommentaireController::destroy` | `MI-13: masquer ou supprimer un contenu` |
| MI-2 — Gestion de la modération humaine | MI-14 — US-06 Gérer utilisateurs | MI-31/MI-32 liste et désactivation | `app/Http/Controllers/UserController.php`, `angular-main-main/src/app/pages/admin-users/*` | `MI-14: gerer les utilisateurs` |
| MI-3 — Modération IA | MI-15 — US-07 Analyser les publications | MI-33 à MI-35 | `app/Services/AiModerationService.php`, `PostController::store`, `routes/api.php` | `MI-15: analyser les publications par IA` |
| MI-3 — Modération IA | MI-16 — US-08 Données personnelles | MI-36/MI-37 détection et confirmation | `PostController::store`, `post-form.component.ts/.html`, `CommentaireController` | `MI-16: avertir les donnees personnelles` |
| MI-3 — Modération IA | MI-17 — US-09 Résultats IA | MI-38/MI-39 affichage et journalisation | `postes-m.component.ts/.html`, colonnes `ai_status`, `ai_category`, `ai_score`, `ai_reason` | `MI-17: afficher les resultats IA` |
| MI-4 — Fiabilité/sécurité/qualité | MI-18 — US-10 Sécuriser le service IA | MI-40/MI-41 clé interne | `config/services.php`, en-tête `X-Internal-Key`, microservice IA | `MI-18: securiser Laravel FastAPI` |
| MI-4 — Fiabilité/sécurité/qualité | MI-19 — US-11 Indisponibilité | MI-42/MI-43 fallback | `AiModerationService::unchecked`, statut `unchecked` | `MI-19: gerer l indisponibilite IA` |
| MI-4 — Fiabilité/sécurité/qualité | MI-20 — US-12 Qualité IA | MI-44/MI-45 jeu de test | dossier `tests`, script d’évaluation à créer | `MI-20: evaluer la qualite IA` |

## Exemple de preuve Git

```bash
git log --decorate --oneline --all
git log --all --grep="MI-"
git branch --all
git show --stat --oneline <commit>
```

## Exemple de branches

- `feature/MI-9/inscription-utilisateur`
- `feature/MI-10/connexion-sanctum`
- `feature/MI-13/moderation-contenus`
- `feature/MI-15/moderation-ia-publications`
- `feature/MI-18/securisation-service-ia`

## Traçabilité démontrée

Pour une évolution principale :

1. identifier la Story Jira ;
2. créer une branche contenant `MI-<numéro>` ;
3. modifier les fichiers concernés ;
4. enregistrer un commit commençant par `MI-<numéro>:`;
5. consulter le commit dans l’historique ;
6. présenter la Story Jira et son fichier Git associé.

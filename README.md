# TicketHub — API de billetterie (dépôt de départ)

Projet fil rouge du module **Back-end avancé : Laravel, API et données** (IFRAN · B3 DEV).

Vous construisez, en équipe, l'API back-end d'une plateforme de billetterie d'événements : concerts, matchs, conférences. Ce dépôt fournit le socle : Laravel, l'environnement Docker, le modèle de données et un jeu de données volumineux. **Aucun endpoint n'est encore écrit** : c'est votre travail, séance après séance.

## Démarrage
## Démarrage

Prérequis : Docker Desktop (WSL2 sous Windows), Git.

    git clone <url-du-depot-de-l-equipe> billetterie && cd billetterie
    cp .env.example .env
    docker compose up -d
    docker compose exec app composer install
    docker compose exec app php artisan key:generate
    docker compose exec app php artisan migrate --seed

Vérification : http://localhost:8000/up doit répondre 200.
Tests : `docker compose exec app php artisan test`
## Équipe et répartition des tâches

| | Membre 1 | Membre 2 | Membre 3 |
|---|---|---|---|
| **Nom** | Kouadio Priscille | Temple | Essoubo |
| **GitHub / GitLab** | `________` | `________` | `________` |
| **Rôle principal** | Dépôt + liste des événements | Environnement + détail d'un événement | Erreurs + pagination + CI |

### Répartition par ticket

| Ticket | Description | Responsable | Relecteur de la PR |
|---|---|---|---|
| BIL-101 | Lancer l'environnement | **Tous** (chacun sur sa machine) | n/a |
| BIL-101 | Rédiger le README « Démarrage » | Temple | Essoubo le suit sans aide pour valider |
| BIL-102 | Créer le dépôt, pousser le starter, ajouter le formateur en lecteur, protéger `main` | Priscille | Temple |
| BIL-102 | Script `composer check` (Pint `--test`, Larastan, Pest) | Temple | Priscille |
| BIL-102 | Bonus : CI qui lance `composer check` à chaque PR (+1 point au checkpoint 1) | Essoubo | Priscille |
| BIL-103 | `GET /api/v1/events` : liste paginée des événements publiés et à venir | Priscille | Temple |
| BIL-104 | `GET /api/v1/events/{event}` : détail avec catégories de billets | Temple | Essoubo |
| BIL-105 | Format d'erreur uniforme (404, 405, 422, 500) | Essoubo | Priscille |
| BIL-106 | Mesures de pagination sur la base `full` + `docs/decisions/001-pagination.md` | Essoubo | Temple |

### Charge de travail estimée

| Membre | Tickets | Durée estimée |
|---|---|---|
| Priscille | BIL-102 (dépôt) + BIL-103 | environ 50 min |
| Temple | BIL-101 (README) + BIL-102 (script) + BIL-104 | environ 55 min |
| Essoubo | BIL-105 + BIL-106 + bonus CI | environ 40 min + bonus |

### Tests Pest (minimum 8, cas d'erreur compris)

Chaque membre écrit les tests de ses propres endpoints.

| Membre | Tests à écrire | Nombre |
|---|---|---|
| Priscille | liste : seulement publiés et à venir (3 publiés + 1 brouillon) · structure `data` / `links` / `meta` · tri par date · `per_page` hors bornes → 422 · nombre de requêtes SQL indépendant du nombre d'événements | 4 à 5 |
| Temple | détail : OK avec catégories (`name`, `price`, `remaining`) · brouillon → 404 · identifiant inexistant → 404 au format du contrat | 3 |
| Essoubo | erreurs : 404 · 405 · 422 avec `errors` · 500 sans trace avec `APP_DEBUG=false` · en-tête `application/problem+json` | 4 à 5 |

### Dépendances entre membres

- **BIL-102 (Priscille) d'abord** : tant que le dépôt d'équipe n'existe pas, personne ne peut pousser. Les autres lancent l'environnement (BIL-101) en attendant.
- **BIL-105 (Essoubo) avant la fin de BIL-104** : la 404 du détail doit suivre le format d'erreur du contrat. Essoubo pousse sa PR d'erreurs en priorité, Temple l'utilise ensuite.
- **`composer check` (Temple) tôt** : il sert à tout le monde avant d'ouvrir une PR.

---

## Règles de travail Git

- Chacun commite **depuis son propre compte** : l'historique sert à vérifier la répartition du travail.
- **Une fonctionnalité = une branche = une pull request** relue par un autre membre.
- `main` est protégée : on ne pousse jamais directement dessus.
- Chaque membre fusionne **au moins une PR**.
- Un conflit dans l'équipe est signalé au formateur dès qu'il apparaît.

**Nommage des branches** : `feature/bil-103-liste-evenements`, `feature/bil-105-erreurs`, `docs/readme-demarrage`...

**Messages de commit** : `feat:`, `fix:`, `test:`, `docs:`, `chore:` (ex. `feat: liste paginée des événements publiés`).

**Avant d'ouvrir une PR**
```bash
docker compose exec app vendor/bin/pint
docker compose exec app composer check
```

---

## Livrable de la séance 1

- [ ] BIL-101 à BIL-106 fusionnés dans `main`, chacun par sa pull request
- [ ] `composer check` passe
- [ ] Au moins 8 tests Pest sur les endpoints v1, cas d'erreur compris
- [ ] README « Démarrage » suivi sans aide par un autre membre
- [ ] `docs/decisions/001-pagination.md` rédigé
- [ ] Chaque membre a fusionné au moins une PR

### Suivi des tickets

| Ticket | Statut | PR |
|---|---|---|
| BIL-101 | ☐ | |
| BIL-102 | ☐ | |
| BIL-103 | ☐ | |
| BIL-104 | ☐ | |
| BIL-105 | ☐ | |
| BIL-106 | ☐ | |

---

## Conditions communes à tous les rendus

Un rendu qui ne respecte pas ces conditions est **plafonné à 10/20** :

- le projet démarre avec `docker compose up` et la commande d'installation du README, sans autre manipulation ;
- la suite de tests Pest passe entièrement ;
- le code est formaté avec Laravel Pint ;
- Larastan passe au niveau 5 minimum ;
- le livrable est identifié par un tag Git (`checkpoint-1`, `checkpoint-2`, `rapport-perf`).

---

## Calendrier du module

| Séance | Thème | Livrable |
|---|---|---|
| S1 | Architecture et contrat d'API | Dépôt initialisé, premiers endpoints testés |
| S2 | Recherche, tri et filtres, documentation OpenAPI | Endpoint de liste testé et documenté |
| S3 | Sécurité, v2 de l'API | **Checkpoint 1** (30 %) + mesure de référence k6 |
| S4 | Cache et files de tâches | Gain du cache mesuré, billet PDF en arrière-plan |
| S5 | Supervision et réplication | **Checkpoint 2** (25 %) |
| S6 | Profilage | Journal de diagnostic |
| S7 | Test de charge et optimisation | **Rapport avant/après** (25 %) |
| S8 | Soutenance | Démo et questions individuelles (20 %) |

---

## Ressources

- Laravel : <https://laravel.com/docs/13.x>
- Docker Compose : <https://docs.docker.com/compose/>
- Pest : <https://pestphp.com/docs>

## Ce que contient le dépôt

| Élément          | Détail                                                                           |
| ---------------- | -------------------------------------------------------------------------------- |
| Framework        | Laravel 13, PHP 8.4                                                              |
| Environnement    | Docker Compose : `app` (PHP-FPM + Nginx), `mysql` (8.4), `redis` (7), `mailpit`  |
| Authentification | Laravel Sanctum installé (utilisé à partir de la séance 3)                       |
| Tests            | Pest, sur une base MySQL dédiée `billetterie_testing`                            |
| Qualité          | Laravel Pint (preset `laravel`), Larastan niveau 5 (`phpstan.neon`)              |
| Routes           | Toutes les routes d'API sont sous `/api/v1`, à déclarer dans `routes/api_v1.php` |

### Adresses utiles

| Service                    | Adresse                                                                                |
| -------------------------- | -------------------------------------------------------------------------------------- |
| API                        | http://localhost:8000 (santé : `/up`)                                                  |
| Mailpit (e-mails envoyés)  | http://localhost:8025                                                                  |
| MySQL depuis votre machine | `127.0.0.1:3307`, base `billetterie`, utilisateur `billetterie`, mot de passe `secret` |
| Redis depuis votre machine | `127.0.0.1:6380`                                                                       |

Un port est déjà pris sur votre machine ? Changez `APP_PORT`, `FORWARD_DB_PORT`… dans `.env`.

> **Sous Linux** : renseignez `USER_ID` et `GROUP_ID` dans `.env` avec le résultat de `id -u` et `id -g`, puis reconstruisez l'image (`docker compose build app`). Sinon, les fichiers créés par `artisan` appartiendront à un autre utilisateur.

## Modèle de données

```
users ──< events >── venues
  │         │
  │         └──< ticket_categories ──< tickets >── orders >── users
  └──< orders
```

| Table               | Contenu                                                                             | Points d'attention                                    |
| ------------------- | ----------------------------------------------------------------------------------- | ----------------------------------------------------- |
| `users`             | Utilisateurs, avec un `role` : `customer`, `organizer`, `admin`                     | Enum `App\Enums\UserRole`                             |
| `venues`            | Lieux : nom, ville, capacité                                                        |                                                       |
| `events`            | Événements : `title`, `category`, `status`, `starts_at`, `organizer_id`, `venue_id` | `status` : `draft`, `published`, `cancelled`          |
| `ticket_categories` | Catégories de billets d'un événement : `name`, `price`, `currency` (XOF), `quota`   | Places restantes = `quota` − nombre de billets émis   |
| `orders`            | Commandes d'un client pour un événement : `status`, `total`, `paid_at`              | `status` : `pending`, `paid`, `cancelled`, `refunded` |
| `tickets`           | Billets émis : `code` (UUID encodé dans le QR), `holder_name`, `scanned_at`         |                                                       |

Les relations Eloquent sont déclarées dans `app/Models` (par exemple `Event::venue()`, `Event::ticketCategories()`, `Event::tickets()`, `TicketCategory::tickets()`).

## Données

### Comptes de démonstration

Mot de passe commun : `password`.

| Rôle           | E-mail                        |
| -------------- | ----------------------------- |
| Administrateur | `admin@tickethub.test`        |
| Organisateur   | `organisateur@tickethub.test` |
| Client         | `client@tickethub.test`       |

### Volume du jeu de données

La variable `SEED_SCALE` du fichier `.env` choisit le volume généré par `php artisan migrate --seed` :

| Valeur               | Volume                                                     | Durée indicative              |
| -------------------- | ---------------------------------------------------------- | ----------------------------- |
| `small` (par défaut) | ~500 utilisateurs, 200 événements, ~5 000 billets          | quelques secondes             |
| `full`               | ~200 000 utilisateurs, 20 000 événements, ~500 000 billets | 20 s à 2 min selon la machine |

Travaillez au quotidien en `small`. Passez en `full` pour les mesures de performance :

```bash
docker compose exec -e SEED_SCALE=full app php artisan migrate:fresh --seed
```

Le jeu de données est déterministe : deux équipes qui lancent le même seed obtiennent les mêmes données, ce qui rend vos mesures comparables.

### Factories pour les tests

Chaque modèle a sa factory, avec des états prêts à l'emploi :

```php
User::factory()->organizer()->create();
Event::factory()->published()->upcoming()->create();
Event::factory()->draft()->create();
Event::factory()->past()->create();
TicketCategory::factory()->quota(1)->for($event)->create();
Order::factory()->paid()->create();
Ticket::factory()->scanned()->create();
```

## Commandes courantes

Toutes les commandes PHP s'exécutent **dans le conteneur** `app` :

```bash
docker compose exec app php artisan test           # tests Pest
docker compose exec app ./vendor/bin/pint           # formatage du code
docker compose exec app ./vendor/bin/phpstan analyse --memory-limit=1G   # analyse statique
docker compose exec app php artisan tinker          # console interactive
docker compose exec app php artisan route:list --path=api
```

## Lab de réplication (séance 5)

Le fichier `docker-compose.replication.yml` ajoute un réplica MySQL (`mysql-replica`, port `3308`) branché sur la source par réplication GTID. Le mode d'emploi est dans l'énoncé de la séance 5 ; le script `docker/mysql/replication/start-replica.sh` démarre la réplication.

## Architecture attendue

Chaque endpoint suit le même découpage (voir l'énoncé de la séance 1) :

| Couche       | Rôle                                     | Emplacement                 |
| ------------ | ---------------------------------------- | --------------------------- |
| Route        | URL versionnée vers un contrôleur        | `routes/api_v1.php`         |
| Form Request | Validation de l'entrée (422 si invalide) | `app/Http/Requests/Api/V1/` |
| Action       | Logique métier, indépendante de HTTP     | `app/Actions/`              |
| API Resource | Format de la réponse JSON : le contrat   | `app/Http/Resources/V1/`    |

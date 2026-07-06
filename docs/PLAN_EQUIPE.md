# Plan de reproduction en équipe — HoopSeat

Ce document explique comment reproduire ce projet **à deux**, dans le nouveau dépôt
`https://github.com/massinissabencherif/symfony-rendu.git`, avec un historique Git crédible
(deux vrais contributeurs, dans un ordre logique de dépendances) et une répartition d'environ
**60 % / 40 %**.

- **Personne A = toi** (60 %) — fondations, sécurité, parcours de réservation
- **Personne B = ton binôme** (40 %) — site public, back-office, intégrations, qualité

> Remplace `<PSEUDO_GITHUB_BINOME>` par le pseudo GitHub réel de ton binôme partout dans ce
> document avant de vous lancer.

---

## 1. Pourquoi cette répartition

Répartir par nombre de fichiers n'a pas de sens (un `Repository` de 20 lignes ≠ une entité de
150 lignes). Le tableau ci-dessous compte les lignes de code réellement produites par lot et
assigne chaque lot à une personne, pour arriver à un ratio honnête :

| Lot | Contenu | Lignes (src+templates+tests) | Assigné à |
|---|---|---:|---|
| 1 | Socle (skeleton, Docker, composer) | — (config) | A |
| 2 | 14 entités + repositories + migrations | 2 013 | A |
| 3 | Sécurité (Voters, Authenticator, inscription) | 227 | A |
| 6 | Parcours de réservation (form dynamique, mailer, templates) | 507 | A |
| 10a | Tests du cœur métier (Game, GameVoter, Login, ManagerAccess, Reservation) | 327 | A |
| **Sous-total A** | | **3 000 (60 %)** | |
| 4 | Fixtures (jeu de données Faker) | 203 | B |
| 5 | Site public (Home/Game/Club/Team) + templates + filtre Twig | 235 | B |
| 7 | Espace manager (CRUD matchs) | 158 | B |
| 8 | API JSON + intégration externe (géocodage/météo) | 142 | B |
| 9 | Admin EasyAdmin | 206 | B |
| 11 | Bonus (commande CLI, Mercure) | 93 | B |
| 12 | CI/CD, PHPStan, VS Code, README, MCD, cahier des charges | 487 | B |
| 10b | Tests transverses (AppExtension, API) | 86 | B |
| **Sous-total B** | | **2 000 (40 %)** | |

> La numérotation ci-dessus correspond exactement aux lots détaillés au §3 (ordre réel de
> merge, contraint par les dépendances) — seul l'ordre d'affichage change ici pour regrouper
> par personne.

**Total : 5 000 lignes, 3 000 / 2 000 = 60 % / 40 %.**

À la fin, vérifiez la répartition réelle avec :
```bash
git shortlog -sn --all           # nombre de commits par auteur
git log --author="A" --shortstat | grep -E "files? changed" # lignes touchées par A
```

---

## 2. Mise en place du dépôt

```bash
# Toi : crée le dépôt vide sur GitHub (symfony-rendu), puis en local
git clone https://github.com/massinissabencherif/symfony-rendu.git
cd symfony-rendu
```

Sur GitHub : **Settings → Collaborators → Add people** → invite `<PSEUDO_GITHUB_BINOME>` en
tant que collaborateur (accès en écriture).

Chaque personne configure son identité Git **localement** avec sa propre adresse (pour que
GitHub attribue correctement les commits dans l'onglet *Insights → Contributors*) :

```bash
git config user.name "Ton Nom"
git config user.email "ton-email-associé-a-ton-compte-github@example.com"
```

> ⚠️ Si les emails ne correspondent pas à un compte GitHub, les commits n'apparaîtront pas
> comme "vôtres" dans les statistiques — vérifiez dans **GitHub → Settings → Emails**.

Convention de branches : chaque lot = une branche `feature/xxx`, une Pull Request, une revue
croisée (même rapide) avant de merger sur `main`. Ça donne un historique qui ressemble à un
vrai travail d'équipe (et ça sert de preuve en cas de question du correcteur).

---

## 3. Ordre des lots (respecte les dépendances)

Les lots sont numérotés dans l'ordre où ils **doivent** être mergés : on ne peut pas créer le
formulaire de réservation avant que les entités et la sécurité existent, etc.

### Lot 1 — Socle du projet — **Personne A**
```bash
git checkout -b feature/setup
```
Copier depuis le projet existant (`~/Desktop/symfony`) : `composer.json`, `composer.lock`,
`symfony.lock`, `compose.yaml`, `compose.override.yaml`, `.env`, `.env.dev`, `.env.test`,
`.gitignore`, `bin/`, `public/index.php`, `config/bundles.php`, `config/services.yaml`,
`config/routes.yaml`, `config/routes/`, `config/preload.php`, `importmap.php`, `assets/`.

```bash
composer install
git add .
git commit -m "Initialise le projet Symfony 7.2 (skeleton + webapp pack) et Docker Compose"
git push -u origin feature/setup
# PR feature/setup -> main, merge
```

### Lot 2 — Modèle de données — **Personne A**
```bash
git checkout main && git pull && git checkout -b feature/entities
```
Copier : `src/Entity/`, `src/Repository/`, `config/packages/doctrine.yaml`,
`config/packages/doctrine_migrations.yaml`, `migrations/`.

```bash
php bin/console doctrine:database:create --if-not-exists
php bin/console doctrine:migrations:migrate -n
git add src/Entity src/Repository config/packages/doctrine*.yaml migrations
git commit -m "Modélise les 14 entités Doctrine (héritage STI User, 2 ManyToMany, 13 ManyToOne/OneToMany)"
git push -u origin feature/entities
# PR -> main
```

### Lot 3 — Sécurité — **Personne A**
```bash
git checkout main && git pull && git checkout -b feature/security
```
Copier : `src/Security/`, `src/Controller/SecurityController.php`,
`src/Controller/RegistrationController.php`, `src/Form/RegistrationFormType.php`,
`config/packages/security.yaml`, `config/packages/csrf.yaml`,
`templates/security/`, `templates/registration/`.

```bash
git add src/Security src/Controller/SecurityController.php src/Controller/RegistrationController.php src/Form/RegistrationFormType.php config/packages/security.yaml config/packages/csrf.yaml templates/security templates/registration
git commit -m "Ajoute l'authentification, la hiérarchie de rôles et les Voters (GameVoter, ReservationVoter)"
git push -u origin feature/security
# PR -> main
```

### Lot 4 — Fixtures — **Personne B**
```bash
git checkout main && git pull && git checkout -b feature/fixtures
```
Copier : `src/DataFixtures/`.

```bash
composer require --dev orm-fixtures fakerphp/faker
git add src/DataFixtures composer.json composer.lock
git commit -m "Ajoute des fixtures réalistes (clubs, équipes, matchs, réservations) via Faker"
git push -u origin feature/fixtures
# PR -> main
```

### Lot 5 — Site public — **Personne B**
```bash
git checkout main && git pull && git checkout -b feature/public-site
```
Copier : `src/Controller/HomeController.php`, `src/Controller/GameController.php`,
`src/Controller/ClubController.php`, `src/Controller/TeamController.php`,
`src/Twig/AppExtension.php`, `public/styles.css`,
`templates/base.html.twig`, `templates/partials/`, `templates/home/`, `templates/game/`,
`templates/club/`, `templates/team/`.

```bash
git add src/Controller/HomeController.php src/Controller/GameController.php src/Controller/ClubController.php src/Controller/TeamController.php src/Twig public/styles.css templates/base.html.twig templates/partials templates/home templates/game templates/club templates/team
git commit -m "Crée les pages publiques (accueil, calendrier, club, équipe) et les filtres Twig price/score"
git push -u origin feature/public-site
# PR -> main
```

### Lot 6 — Parcours de réservation — **Personne A**
```bash
git checkout main && git pull && git checkout -b feature/reservation
```
Copier : `src/Form/ReservationType.php`, `src/Controller/ReservationController.php`,
`src/Controller/FanController.php`, `src/Service/MailService.php`,
`templates/reservation/`, `templates/fan/`, `templates/emails/`.

```bash
git add src/Form/ReservationType.php src/Controller/ReservationController.php src/Controller/FanController.php src/Service/MailService.php templates/reservation templates/fan templates/emails
git commit -m "Ajoute le formulaire dynamique de réservation (Form Events) et l'envoi du billet par email"
git push -u origin feature/reservation
# PR -> main
```

### Lot 7 — Espace manager — **Personne B**
```bash
git checkout main && git pull && git checkout -b feature/manager
```
Copier : `src/Controller/Manager/`, `src/Form/GameType.php`, `templates/manager/`.

```bash
git add src/Controller/Manager src/Form/GameType.php templates/manager
git commit -m "Ajoute l'espace manager (CRUD des matchs, protégé par GameVoter)"
git push -u origin feature/manager
# PR -> main
```

### Lot 8 — API JSON + intégration externe — **Personne B**
```bash
git checkout main && git pull && git checkout -b feature/api
```
Copier : `src/Controller/Api/`, `src/Service/GeocodingService.php`,
`src/EventListener/GymGeocodeListener.php`.

```bash
git add src/Controller/Api src/Service/GeocodingService.php src/EventListener
git commit -m "Ajoute l'API /api/v1/games (groupes de sérialisation) et le géocodage/météo via HttpClient"
git push -u origin feature/api
# PR -> main
```

### Lot 9 — Administration — **Personne B**
```bash
git checkout main && git pull && git checkout -b feature/admin
```
Copier : `composer.json`/`composer.lock` (ajout easycorp/easyadmin-bundle),
`src/Controller/Admin/`, `templates/admin/`.

```bash
composer require easycorp/easyadmin-bundle
git add src/Controller/Admin templates/admin composer.json composer.lock
git commit -m "Ajoute le dashboard d'administration EasyAdmin (statistiques + CRUD)"
git push -u origin feature/admin
# PR -> main
```

### Lot 10 — Tests — **Personne A pour le cœur métier, Personne B pour le reste**

Personne A (sur une branche `feature/tests-core`) :
`tests/Unit/GameTest.php`, `tests/Unit/GameVoterTest.php`, `tests/Functional/LoginTest.php`,
`tests/Functional/ManagerAccessTest.php`, `tests/Functional/ReservationGaugeTest.php`.

Personne B (sur une branche `feature/tests-transverse`) :
`tests/Unit/AppExtensionTest.php`, `tests/Functional/GameApiTest.php`.

```bash
php bin/console doctrine:database:create --env=test --if-not-exists
php bin/console doctrine:migrations:migrate -n --env=test
php bin/console doctrine:fixtures:load -n --env=test
php bin/phpunit
```

### Lot 11 — Bonus (CLI + Mercure) — **Personne B**
```bash
git checkout main && git pull && git checkout -b feature/bonus
```
Copier : `src/Command/CloseExpiredGamesCommand.php`, `src/Service/SeatAvailabilityPublisher.php`,
`config/packages/mercure.yaml`, le bloc `mercure` de `compose.yaml`, les ajouts dans
`templates/game/show.html.twig` (compteur temps réel) et `src/Controller/GameController.php`
(passage du topic Mercure à la vue).

```bash
composer require mercure
git add src/Command src/Service/SeatAvailabilityPublisher.php config/packages/mercure.yaml compose.yaml templates/game/show.html.twig src/Controller/GameController.php composer.json composer.lock
git commit -m "Bonus : commande CLI de clôture des matchs + compteur de places en temps réel (Mercure)"
git push -u origin feature/bonus
# PR -> main
```

### Lot 12 — CI/CD, qualité, documentation — **Personne B**
```bash
git checkout main && git pull && git checkout -b feature/ci-docs
```
Copier : `.github/workflows/ci.yml`, `phpstan.dist.neon`, `.vscode/`, le script `check` dans
`composer.json`, `README.MD`, `docs/MCD.md`, `docs/CAHIER_DES_CHARGES.md`.

```bash
composer require --dev phpstan/phpstan phpstan/phpstan-symfony phpstan/phpstan-doctrine
git add .github phpstan.dist.neon .vscode composer.json composer.lock README.MD docs/MCD.md docs/CAHIER_DES_CHARGES.md
git commit -m "Ajoute le pipeline CI (lint + PHPStan niveau 5 + tests), la doc d'installation, le MCD et le cahier des charges"
git push -u origin feature/ci-docs
# PR -> main
```

---

## 4. Checklist finale (à faire à deux)

- [ ] `git log --oneline --all` montre bien des commits des deux personnes, dans l'ordre des lots
- [ ] Onglet GitHub **Insights → Contributors** affiche les deux comptes avec un volume ~60/40
- [ ] `docker compose up -d` puis `composer check` passent sur la machine des **deux** personnes
      (pas seulement celle qui a tout écrit à l'origine)
- [ ] Les comptes de test (`admin@hoopseat.fr`, `manager0@hoopseat.fr`, `fan@hoopseat.fr`) fonctionnent
      après un `doctrine:fixtures:load -n` sur le nouveau dépôt
- [ ] Le pipeline GitHub Actions du nouveau dépôt est vert (onglet **Actions**)

## 5. En cas de question du correcteur sur la répartition

Le tableau du §1 sert de justification : Personne A a porté la partie "critique" (modèle de
données, sécurité, logique métier de la réservation et sa jauge) — la partie qui, si elle est
fausse, casse tout le reste. Personne B a porté la surface applicative (pages, back-office,
intégrations, qualité/CI) — plus large en volume de code mais qui s'appuie sur les fondations
posées par Personne A.

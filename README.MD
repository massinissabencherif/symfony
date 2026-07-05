# HoopSeat 🏀

Plateforme de réservation de places pour matchs de basket amateur — projet de fin de cycle Symfony 7.2.

Les petits clubs de basket n'ont aucun outil de billetterie. HoopSeat permet aux **responsables de clubs** de publier leurs matchs à domicile et gérer leur jauge de salle, aux **fans** de suivre leurs équipes, réserver leurs places et recevoir leur billet par email, et à l'**admin** de valider les clubs et superviser la plateforme.

> Documentation complète : [cahier des charges & cas d'utilisation](docs/CAHIER_DES_CHARGES.md), [MCD/UML](docs/MCD.md), [guide technique & roadmap de conception](docs/GUIDE_PROJET.md). Ce README couvre l'installation et l'état réel du projet tel que livré.

---

## 1. Fonctionnalités livrées

| Catégorie | Détail |
|---|---|
| **Base de données** | 14 entités Doctrine, héritage STI (`User` → `Fan`/`ClubManager`/`Admin`), 2 relations ManyToMany (`Fan↔Team`, `Competition↔Team`), 13 relations ManyToOne/OneToMany |
| **Sécurité** | Login/logout natif, hash des mots de passe, 3 rôles hiérarchisés (`ROLE_USER < ROLE_MANAGER < ROLE_ADMIN`), 2 Voters (`GameVoter`, `ReservationVoter`) |
| **API** | `GET /api/v1/games` et `/api/v1/games/{id}` en JSON avec groupes de sérialisation (`game:list`/`game:read`) |
| **Emails** | Bienvenue à l'inscription, billet à la réservation — envoyés via Messenger (asynchrone) et visibles dans Mailpit |
| **API externe** | Géocodage automatique des gymnases (API Adresse data.gouv.fr) à la création + météo du jour de match (Open-Meteo) |
| **Admin** | Dashboard EasyAdmin avec statistiques (clubs en attente, taux de remplissage, top matchs) + CRUD Clubs/Équipes/Gymnases/Compétitions/Matchs |
| **Formulaire dynamique** | Le formulaire de réservation recharge les catégories de billets selon le match choisi (Form Events) |
| **QueryBuilder** | `GameRepository::findUpcomingWithDetails()` hydrate toutes les relations en une requête (anti N+1) |
| **Pages Twig** | 15 pages (accueil, calendrier, détail match, club, équipe, profil fan, réservations, équipes suivies, connexion, inscription, dashboard manager, CRUD manager...) + filtres `\|price` et `\|score` |
| **Tests** | 20 tests (unitaires + fonctionnels), voir [§5](#5-tests) |
| **CI/CD** | Pipeline GitHub Actions : lint YAML/Twig/container, PHPStan niveau 5, tests |
| **Bonus** | Commande CLI `app:games:close-expired`, emails asynchrones via Messenger, **temps réel via Mercure** (le compteur de places restantes sur la page d'un match se met à jour en direct chez tous les visiteurs dès qu'une réservation est créée ou annulée) |

**Non implémenté** (pistes bonus laissées ouvertes) : génération d'image QR code dans le billet (le package `endroid/qr-code` est installé mais pas encore branché), déploiement en ligne.

---

## 2. Prérequis

| Outil | Version |
|---|---|
| PHP | ≥ 8.2 (extensions `pdo_pgsql`, `intl`, `xml`, `mbstring`) |
| Composer | ≥ 2.x |
| Docker + Docker Compose | pour Postgres, Mailpit et le hub Mercure |

Le Symfony CLI n'est pas requis : le projet a été créé via `composer create-project` et se lance avec le serveur PHP intégré ou `symfony serve` si vous l'avez installé.

---

## 3. Installation

```bash
# 1. Cloner le dépôt
git clone <url-du-depot> hoopseat
cd hoopseat

# 2. Installer les dépendances PHP
composer install

# 3. Monter les conteneurs (Postgres + Mailpit + Mercure)
docker compose up -d
```

> ⚠️ **Ports non standards** : par défaut ce projet expose Postgres sur `5433` (au lieu de `5432`), Mailpit sur `1026`/`8026` (au lieu de `1025`/`8025`) et le hub Mercure sur `3010` (au lieu de `443`, et en HTTP plutôt qu'HTTPS pour éviter les soucis de certificat auto-signé en local), pour éviter tout conflit avec des services déjà installés sur votre machine. C'est déjà configuré dans `compose.yaml` et `.env.local`/`.env.test.local`. Si ces ports sont libres chez vous, vous pouvez les remettre à leurs valeurs standards dans ces fichiers.

```bash
# 4. Créer la base et exécuter les migrations
php bin/console doctrine:database:create --if-not-exists
php bin/console doctrine:migrations:migrate -n

# 5. Charger les fixtures (jeu de données de test réaliste : clubs, matchs, réservations...)
php bin/console doctrine:fixtures:load -n

# 6. Lancer le serveur
symfony serve -d
# ou, sans Symfony CLI :
php -S 127.0.0.1:8000 -t public
```

L'application est disponible sur **http://127.0.0.1:8000**.

### Emails

Les emails (bienvenue, billet) sont envoyés **de façon asynchrone** via Messenger. Pour qu'ils partent réellement vers Mailpit, un worker doit tourner en parallèle :

```bash
php bin/console messenger:consume async -vv
```

Consultez ensuite les emails reçus sur **http://127.0.0.1:8026** (Mailpit).

### Temps réel (Mercure)

Sur la page d'un match (`/matchs/{id}`), le nombre de places restantes se met à jour **en direct**
chez tous les visiteurs dès qu'une réservation est créée ou annulée par n'importe qui, sans
recharger la page (`SeatAvailabilityPublisher` publie sur le hub Mercure, la page s'y abonne via
`EventSource`). Pour le démontrer : ouvrez le même match dans deux navigateurs (ou deux onglets),
réservez dans l'un, observez le compteur se mettre à jour instantanément dans l'autre.

---

## 4. Comptes de test

Après le chargement des fixtures :

| Rôle | Email | Mot de passe |
|---|---|---|
| `ROLE_ADMIN` | admin@hoopseat.fr | admin1234 |
| `ROLE_MANAGER` | manager0@hoopseat.fr (à manager14@hoopseat.fr) | manager1234 |
| `ROLE_USER` (fan) | fan@hoopseat.fr (à fan59@hoopseat.fr) | fan1234 |

Les fixtures génèrent 15 clubs (45 équipes, ~600 joueurs), 12 gymnases, 3 compétitions, 60 matchs sur 3 mois glissants, 60 fans et plusieurs centaines de réservations/paiements cohérents avec la jauge de chaque salle.

---

## 5. Tests

```bash
# Préparer la base de test (une seule fois, ou après un changement d'entités)
php bin/console doctrine:database:create --env=test --if-not-exists
php bin/console doctrine:migrations:migrate -n --env=test
php bin/console doctrine:fixtures:load -n --env=test

# Lancer toute la suite (20 tests : Unit + Functional)
php bin/phpunit

# Un fichier ou un test précis
php bin/phpunit tests/Unit/GameTest.php
php bin/phpunit --filter testFanCanLogIn
```

Ce que couvrent les tests :
- **Unit** : jauge de salle (`Game::getRemainingSeats`), calcul du prix total d'une réservation, filtres Twig `price`/`score`, `GameVoter` (autorisations manager/admin).
- **Functional** : connexion/déconnexion, accès refusé aux anonymes sur `/reservation`, contrôle d'accès manager (403 sur le match d'un autre club, 200 sur son propre match), API `/api/v1/games`, refus de réservation quand la salle est pleine.

## 6. Qualité (avant chaque commit)

```bash
composer check
```

Ce script enchaîne : lint YAML/Twig/container, PHPStan niveau 5, et la suite PHPUnit. C'est exactement ce que la CI GitHub Actions exécute (voir `.github/workflows/ci.yml`).

---

## 7. Commandes utiles

```bash
php bin/console debug:router                  # lister toutes les routes
php bin/console doctrine:fixtures:load -n      # ⚠️ vide la base et recharge le jeu de données
php bin/console app:games:close-expired        # clôture les matchs passés, libère les réservations non payées
php bin/console messenger:consume async -vv    # envoie réellement les emails en attente
```

---

## 8. Structure du projet

```
src/
├── Entity/            14 entités (STI User/Fan/ClubManager/Admin + Club, Team, Player, Gym,
│                       Competition, Game, TicketCategory, Reservation, Payment, Notification)
├── Repository/         dont GameRepository (QueryBuilder anti N+1) et ReservationRepository
├── Security/           AppAuthenticator + Voter/GameVoter, Voter/ReservationVoter
├── Form/               ReservationType (Form Events), GameType
├── Service/            MailService, GeocodingService, SeatAvailabilityPublisher (Mercure)
├── EventListener/      GymGeocodeListener (géocode un gymnase à sa création)
├── Twig/               AppExtension (filtres price/score)
├── Command/            CloseExpiredGamesCommand
├── Controller/         pages publiques, Manager/, Api/, Admin/ (EasyAdmin)
└── DataFixtures/       AppFixtures (Faker)

templates/              15 pages + partials + emails
tests/Unit/             GameTest, GameVoterTest, AppExtensionTest
tests/Functional/       LoginTest, ManagerAccessTest, GameApiTest, ReservationGaugeTest
.github/workflows/ci.yml
```

# Projet de Fin de Cycle — Symfony 6.x/7.x
## Sujet : "HoopSeat" — Réservation de places pour matchs de basket amateur
### Analyse complète, Roadmap & Guide technique (VS Code)

---

# 1. Analyse du sujet

## 1.1 Ce qui est attendu (synthèse des exigences)

| Catégorie | Exigence | Obligatoire |
|---|---|---|
| **Documentation** | Cahier des charges, MCD/UML, Fixtures, README détaillé | ✅ |
| **Base de données** | ≥ 10 entités Doctrine | ✅ |
| **Base de données** | Héritage d'entités (STI ou CTI) | ✅ |
| **Base de données** | ≥ 2 relations ManyToMany | ✅ |
| **Base de données** | ≥ 8 relations OneToMany/ManyToOne | ✅ |
| **Sécurité** | Security Component + Password Hasher + login/logout natif | ✅ |
| **Sécurité** | ≥ 3 rôles hiérarchisés | ✅ |
| **Sécurité** | ≥ 1 Voter personnalisé | ✅ |
| **API** | Endpoint `/api/v1/...` en JSON avec Serializer (groupes) | ✅ |
| **API** | Mailer/Notifier (emails transactionnels) | ✅ |
| **API** | Consommation d'une API externe via HttpClient | ✅ |
| **Fonctionnel** | Interface d'administration (Twig custom ou EasyAdmin) | ✅ |
| **Fonctionnel** | Formulaires dynamiques (Form Events) | ✅ |
| **Fonctionnel** | QueryBuilder + jointures (anti N+1) | ✅ |
| **Fonctionnel** | ≥ 10 pages Twig (héritage, filtres custom, UX soignée) | ✅ |
| **Tests** | ≥ 1 test unitaire + ≥ 1 test fonctionnel (WebTestCase) | ✅ |
| **CI/CD** | Pipeline (lint + PHPStan niveau 5 + tests) | ✅ |
| **Déploiement** | Application en ligne | ✅ |
| **Bonus** | Mercure, Messenger, Commandes CLI, Infection PHP, DDD/TDD | ⭐ |

## 1.2 Le sujet : HoopSeat 🏀

> **HoopSeat** — Plateforme de réservation de places pour les matchs de basket amateur (championnats départementaux et régionaux).

**Le pitch** : les petits clubs de basket n'ont aucun outil de billetterie. Les spectateurs (familles, licenciés, supporters locaux) ne savent pas quand jouent les équipes, ni s'il reste de la place dans les petits gymnases (souvent 150-300 places). HoopSeat permet aux **responsables de clubs** de publier leurs matchs à domicile, gérer les tarifs (plein, réduit, licencié, gratuit -12 ans) et la jauge de leur salle ; aux **fans** de suivre leurs équipes favorites, réserver leurs places et recevoir leur billet par email ; et à l'**admin** de valider les clubs et superviser la plateforme.

**Les rôles** :
- `ROLE_USER` (Fan) : parcourt les matchs, suit des équipes, réserve, annule ses propres réservations, note l'ambiance après le match.
- `ROLE_MANAGER` (ClubManager) : gère son club, ses équipes, ses joueurs, crée/modifie **uniquement ses** matchs, consulte les réservations et le taux de remplissage.
- `ROLE_ADMIN` : valide les nouveaux clubs, gère les compétitions et les gymnases, accès à toutes les statistiques.

**Modèle de données (14 entités)** :

```
User (abstraite, héritage STI)
 ├── Fan (spectateur)
 ├── ClubManager (responsable de club)
 └── Admin

Club ──────ManyToOne──> ClubManager
Team ──────ManyToOne──> Club            (Seniors M, Seniors F, U18...)
Player ────ManyToOne──> Team

Game ──────ManyToOne──> Gym             (le gymnase)
Game ──────ManyToOne──> Competition     (le championnat)
Game ──────ManyToOne──> Team (homeTeam)
Game ──────ManyToOne──> Team (awayTeam)
Game ──────OneToMany──> TicketCategory  (plein 8€, réduit 5€, licencié 3€...)

Fan ─────ManyToMany──> Team             (équipes suivies)        ← MtM n°1
Competition ─ManyToMany─> Team          (équipes engagées)       ← MtM n°2

Reservation ──ManyToOne──> Fan
Reservation ──ManyToOne──> Game
Reservation ──ManyToOne──> TicketCategory
Reservation ──OneToMany──> Payment

Notification ──ManyToOne──> User
```

**Comptage des exigences** :
- Entités : User + Fan + ClubManager + Admin (STI) + Club + Team + Player + Gym + Competition + Game + TicketCategory + Reservation + Payment + Notification = **14 entités** ✅
- ManyToMany : Fan↔Team (favoris) et Competition↔Team (engagement) = **2** ✅
- ManyToOne/OneToMany : Club→Manager, Team→Club, Player→Team, Game→Gym, Game→Competition, Game→homeTeam, Game→awayTeam, TicketCategory→Game, Reservation→Fan, Reservation→Game, Reservation→TicketCategory, Payment→Reservation, Notification→User = **13** ✅

> ⚠️ **Piège de nommage important** : n'appelez PAS votre entité `Match` ! `match` est un **mot-clé réservé de PHP 8** (expression match) — la classe ne compilera même pas — et c'est aussi un mot réservé SQL dans MySQL. Utilisez `Game`. Ce genre de détail montre votre maîtrise en soutenance.

**Idées qui rendent le projet vivant** :
- Jauge de salle : la réservation est refusée quand `capacité du gymnase − places réservées = 0` (belle logique métier à tester unitairement).
- Billet par email avec référence unique (bonus : QR code via `endroid/qr-code`).
- API externe : **géocodage des gymnases** via l'API Adresse du gouvernement (gratuite, sans clé) pour afficher une carte + itinéraire, et/ou météo du jour de match (utile pour les salles mal chauffées 😄).
- Temps réel (bonus Mercure) : compteur de "places restantes" qui se met à jour en direct sur la page d'un match.

---

# 2. Roadmap (plan de travail en 7 phases)

> Durée indicative pour un groupe de 2-3 personnes : 6 à 8 semaines.

## Phase 0 — Cadrage & conception (3-4 jours)
- [ ] Rédiger le **cahier des charges** de HoopSeat : use cases par rôle (Fan réserve une place, Manager publie un match, Admin valide un club…)
- [ ] Dessiner le **MCD / diagramme UML** à partir du schéma ci-dessus (draw.io, dbdiagram.io, ou PlantUML dans VS Code)
- [ ] Créer le dépôt Git (GitHub/GitLab), convention de branches (`main`, `develop`, `feature/*`)
- [ ] Tableau Kanban (GitHub Projects, Trello) avec toutes les tâches de ce guide

## Phase 1 — Initialisation du projet (1-2 jours)
- [ ] Installer l'environnement (PHP 8.2+, Composer, Symfony CLI, Docker)
- [ ] `symfony new hoopseat --webapp` (Symfony 7.x avec Twig, Doctrine, Security, Mailer inclus)
- [ ] Configurer la base de données (`.env.local` + Docker Compose PostgreSQL)
- [ ] Premier commit + mise en place du **pipeline CI dès le début** (lint + PHPStan), pas à la fin !

## Phase 2 — Modèle de données (1 semaine)
- [ ] Créer les 14 entités avec `php bin/console make:entity`
- [ ] Implémenter l'**héritage STI** sur `User` (Fan / ClubManager / Admin)
- [ ] Modéliser les relations (2 MtM, 13 MtO/OtM) — attention aux **2 ManyToOne vers Team** dans Game (homeTeam/awayTeam)
- [ ] Générer et exécuter les migrations
- [ ] **Fixtures** avec Faker : 15 clubs, 30 équipes, 200 joueurs, 60 matchs sur 3 mois, 300 fans, 800 réservations

## Phase 3 — Sécurité (3-4 jours)
- [ ] `make:user` + `make:auth` (formulaire de connexion natif)
- [ ] Inscription Fan avec hachage du mot de passe + email de bienvenue
- [ ] Hiérarchie de rôles : `ROLE_ADMIN > ROLE_MANAGER > ROLE_USER`
- [ ] **Voter personnalisé** `GameVoter` : un manager ne modifie que les matchs de SON club ; suppression interdite si des réservations existent
- [ ] Second Voter possible : `ReservationVoter` (un fan n'annule que SES réservations)
- [ ] `access_control` pour cloisonner `/admin`, `/manager`, `/reservation`

## Phase 4 — Fonctionnalités métier & front (2 semaines)
- [ ] CRUD : matchs (côté manager), réservations (côté fan), clubs/gymnases/compétitions (côté admin)
- [ ] Logique de jauge : blocage de la réservation si la salle est pleine
- [ ] **Formulaire dynamique** avec Form Events : le choix du match recharge les catégories de billets disponibles
- [ ] **QueryBuilder** : recherche de matchs filtrée (par équipe, compétition, date, ville) avec jointures anti-N+1
- [ ] 10+ pages Twig : accueil, calendrier des matchs, détail match, recherche, page club, page équipe, profil fan, mes réservations, mes équipes suivies, connexion, inscription, dashboard manager
- [ ] Héritage de templates + **filtre Twig personnalisé** (ex. affichage du score, prix formaté)
- [ ] Interface d'administration (EasyAdminBundle recommandé)

## Phase 5 — API & intégrations (1 semaine)
- [ ] API `/api/v1/games` (liste + détail) avec groupes de sérialisation
- [ ] **API externe** : géocodage des gymnases (API Adresse data.gouv.fr) et/ou météo
- [ ] Emails : bienvenue à l'inscription, billet à la réservation, alerte "nouveau match de votre équipe suivie"

## Phase 6 — Qualité, tests, CI/CD (1 semaine)
- [ ] Test unitaire : calcul du prix total d'une réservation + refus quand la salle est pleine
- [ ] Test fonctionnel WebTestCase : scénario de connexion / réservation
- [ ] PHPStan niveau 5+ sans erreur, lint Twig/YAML/container OK
- [ ] Pipeline GitHub Actions complet et vert

## Phase 7 — Déploiement & livrables (3-4 jours)
- [ ] Déploiement en ligne (Render / Platform.sh / VPS)
- [ ] README complet (installation, migrations, fixtures, tests, **comptes de test par rôle**)
- [ ] Relecture du cahier des charges, MCD à jour
- [ ] (Bonus) Messenger pour les emails asynchrones, commande CLI, Mercure sur les places restantes

---

# 3. Explications techniques (pour coder dans VS Code)

## 3.0 Configuration de VS Code

Extensions indispensables :

| Extension | Utilité |
|---|---|
| **PHP Intelephense** (bmewburn) | Autocomplétion, navigation, refactoring PHP |
| **Symfony for VSCode** (TheNouillet) | Navigation routes/services/templates |
| **Twig Language 2** | Coloration et snippets Twig |
| **PHP DocBlocker** | Génération de PHPDoc |
| **DotENV** | Coloration des fichiers .env |
| **Docker** | Gestion des conteneurs |
| **GitLens** | Historique Git avancé |
| **PlantUML** | Dessiner le diagramme UML directement dans VS Code |

Réglage conseillé (`.vscode/settings.json` à la racine du projet) :

```json
{
  "intelephense.environment.phpVersion": "8.3.0",
  "files.associations": { "*.html.twig": "twig" },
  "editor.formatOnSave": true
}
```

Terminal intégré de VS Code (`Ctrl + ù` sur clavier FR) : c'est là que vous lancerez toutes les commandes `symfony` et `php bin/console`.

---

## 3.1 Héritage d'entités Doctrine (STI)

**Single Table Inheritance** = une seule table SQL `user`, une colonne discriminante indique la sous-classe (fan, manager, admin).

```php
// src/Entity/User.php
#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\InheritanceType('SINGLE_TABLE')]
#[ORM\DiscriminatorColumn(name: 'discr', type: 'string')]
#[ORM\DiscriminatorMap([
    'fan' => Fan::class,
    'manager' => ClubManager::class,
    'admin' => Admin::class,
])]
abstract class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 180, unique: true)]
    private ?string $email = null;

    #[ORM\Column]
    private array $roles = [];

    #[ORM\Column]
    private ?string $password = null;
    // ... getters/setters
}
```

```php
// src/Entity/Fan.php
#[ORM\Entity]
class Fan extends User
{
    /** Équipes suivies — ManyToMany n°1 */
    #[ORM\ManyToMany(targetEntity: Team::class, inversedBy: 'followers')]
    #[ORM\JoinTable(name: 'fan_team')]
    private Collection $followedTeams;

    #[ORM\OneToMany(mappedBy: 'fan', targetEntity: Reservation::class)]
    private Collection $reservations;
}
```

```php
// src/Entity/ClubManager.php
#[ORM\Entity]
class ClubManager extends User
{
    #[ORM\Column(length: 20, nullable: true)]
    private ?string $ffbbLicense = null;   // n° de licence FFBB

    #[ORM\OneToMany(mappedBy: 'manager', targetEntity: Club::class)]
    private Collection $clubs;
}
```

> ⚠️ Piège STI : les colonnes propres aux sous-classes doivent être **nullable** en base (elles n'existent pas pour les autres types). Si vos sous-types divergent beaucoup, préférez Class Table Inheritance (`JOINED`).

## 3.2 Relations Doctrine

**Le cas intéressant du projet : deux ManyToOne vers la même entité** (équipe à domicile / à l'extérieur) :

```php
// src/Entity/Game.php
#[ORM\Entity(repositoryClass: GameRepository::class)]
class Game
{
    #[ORM\ManyToOne(inversedBy: 'homeGames')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Team $homeTeam = null;

    #[ORM\ManyToOne(inversedBy: 'awayGames')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Team $awayTeam = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?Gym $gym = null;

    #[ORM\ManyToOne(inversedBy: 'games')]
    private ?Competition $competition = null;

    #[ORM\OneToMany(mappedBy: 'game', targetEntity: TicketCategory::class, cascade: ['persist'])]
    private Collection $ticketCategories;

    #[ORM\Column]
    private ?\DateTimeImmutable $playedAt = null;

    #[ORM\Column(nullable: true)]
    private ?int $homeScore = null;   // rempli après le match

    #[ORM\Column(nullable: true)]
    private ?int $awayScore = null;
}
```

Côté `Team`, deux collections distinctes : `homeGames` et `awayGames`.

**ManyToMany n°2** (équipes engagées dans une compétition) :

```php
// src/Entity/Competition.php
#[ORM\ManyToMany(targetEntity: Team::class, inversedBy: 'competitions')]
#[ORM\JoinTable(name: 'competition_team')]
private Collection $teams;
```

**Entité pivot riche** : `Reservation` relie Fan, Game et TicketCategory tout en portant des données (`quantity`, `status`, `reference`, `createdAt`) — c'est plus valorisé qu'une simple ManyToMany.

> 💡 Utilisez toujours `make:entity`, qui génère les deux côtés de la relation et les méthodes `add/remove`.

**La logique métier phare — la jauge de salle** (dans l'entité Game) :

```php
public function getRemainingSeats(): int
{
    $reserved = 0;
    foreach ($this->reservations as $r) {
        if ($r->getStatus() !== Reservation::STATUS_CANCELLED) {
            $reserved += $r->getQuantity();
        }
    }
    return max(0, $this->gym->getCapacity() - $reserved);
}
```

(En production, on calculera plutôt ce chiffre par une requête SUM dans le Repository — voir 3.8.)

## 3.3 Sécurité : authentification, rôles, Voter

**Génération** :
```bash
php bin/console make:user           # entité User + hashage configuré
php bin/console make:auth           # 1 → Login form authenticator
php bin/console make:registration-form
```

**Hiérarchie des rôles** (`config/packages/security.yaml`) :

```yaml
security:
    role_hierarchy:
        ROLE_MANAGER: ROLE_USER
        ROLE_ADMIN: [ROLE_MANAGER, ROLE_USER]

    access_control:
        - { path: ^/admin, roles: ROLE_ADMIN }
        - { path: ^/manager, roles: ROLE_MANAGER }
        - { path: ^/reservation, roles: ROLE_USER }
```

**Voter personnalisé** — la pièce maîtresse : un manager ne peut modifier que les matchs **de son club**, et ne peut supprimer un match que s'il n'a **aucune réservation**.

```php
// src/Security/Voter/GameVoter.php
class GameVoter extends Voter
{
    public const EDIT = 'GAME_EDIT';
    public const DELETE = 'GAME_DELETE';

    public function __construct(private Security $security) {}

    protected function supports(string $attribute, mixed $subject): bool
    {
        return in_array($attribute, [self::EDIT, self::DELETE])
            && $subject instanceof Game;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();
        if (!$user instanceof User) return false;

        // L'admin peut tout faire
        if ($this->security->isGranted('ROLE_ADMIN')) return true;

        if (!$user instanceof ClubManager) return false;

        /** @var Game $game */
        $game = $subject;
        $isOwner = $game->getHomeTeam()->getClub()->getManager() === $user;

        return match ($attribute) {
            self::EDIT   => $isOwner,
            self::DELETE => $isOwner && $game->getReservations()->isEmpty(),
            default      => false,
        };
    }
}
```

Utilisation dans un contrôleur :
```php
#[Route('/manager/game/{id}/edit')]
public function edit(Game $game): Response
{
    $this->denyAccessUnlessGranted('GAME_EDIT', $game);
    // ...
}
```
Et dans Twig : `{% if is_granted('GAME_EDIT', game) %}<a href="...">Modifier</a>{% endif %}`

> ⭐ Facile à ajouter : un `ReservationVoter` (`RESERVATION_CANCEL` : seulement si `reservation.fan === user` et si le match n'a pas encore eu lieu). Deux Voters valent mieux qu'un en soutenance.

## 3.4 API JSON avec le Serializer (groupes)

```php
// src/Entity/Game.php
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Column]
#[Groups(['game:read', 'game:list'])]
private ?\DateTimeImmutable $playedAt = null;

#[ORM\ManyToOne(inversedBy: 'homeGames')]
#[Groups(['game:read', 'game:list'])]
private ?Team $homeTeam = null;

#[ORM\ManyToOne]
#[Groups(['game:read'])]   // détail seulement : gym + adresse
private ?Gym $gym = null;
```

N'oubliez pas de mettre `#[Groups(...)]` aussi sur les champs de `Team` et `Gym` que vous voulez exposer (ex. `name`, `city`), sinon le JSON contiendra des objets vides.

```php
// src/Controller/Api/GameApiController.php
#[Route('/api/v1')]
class GameApiController extends AbstractController
{
    #[Route('/games', methods: ['GET'])]
    public function list(GameRepository $repo): JsonResponse
    {
        return $this->json($repo->findUpcomingWithDetails(), 200, [], [
            'groups' => ['game:list'],
        ]);
    }

    #[Route('/games/{id}', methods: ['GET'])]
    public function show(Game $game): JsonResponse
    {
        return $this->json($game, 200, [], ['groups' => ['game:read']]);
    }
}
```

> Les groupes évitent les références circulaires (Game → Reservations → Fan → Reservations…) et contrôlent finement le JSON exposé.

## 3.5 Envoi d'emails (Mailer)

Deux emails transactionnels naturels pour HoopSeat : bienvenue à l'inscription, et **billet de réservation** :

```php
// Après le flush de la réservation :
$email = (new TemplatedEmail())
    ->from(new Address('noreply@hoopseat.fr', 'HoopSeat'))
    ->to($reservation->getFan()->getEmail())
    ->subject(sprintf('Vos places pour %s vs %s',
        $reservation->getGame()->getHomeTeam()->getName(),
        $reservation->getGame()->getAwayTeam()->getName()))
    ->htmlTemplate('emails/ticket.html.twig')
    ->context(['reservation' => $reservation]);

$mailer->send($email);
```

En dev, utilisez **Mailpit** (voir Docker plus bas) : tous les mails sont capturés et consultables sur `http://localhost:8025`, sans rien envoyer réellement.

> ⭐ Bonus : ajoutez un QR code de la référence de réservation dans le mail (`composer require endroid/qr-code`), et rendez l'envoi **asynchrone** avec Messenger (router `SendEmailMessage` vers un transport `async`).

## 3.6 Consommation d'API externe (HttpClient)

Le choix parfait pour ce sujet : **l'API Adresse du gouvernement** (gratuite, sans clé, française) pour géocoder les gymnases à leur création — on stocke lat/lon et on affiche une carte + un lien d'itinéraire sur la page du match.

```php
// src/Service/GeocodingService.php
class GeocodingService
{
    public function __construct(private HttpClientInterface $client) {}

    /** @return array{lat: float, lon: float}|null */
    public function geocode(string $address, string $city): ?array
    {
        try {
            $response = $this->client->request('GET', 'https://api-adresse.data.gouv.fr/search/', [
                'query' => ['q' => "$address $city", 'limit' => 1],
            ]);
            $data = $response->toArray();
            $coords = $data['features'][0]['geometry']['coordinates'] ?? null;

            return $coords ? ['lat' => $coords[1], 'lon' => $coords[0]] : null;
        } catch (TransportExceptionInterface) {
            return null;   // ne jamais casser la page si l'API est down
        }
    }
}
```

Appelez ce service dans le contrôleur (ou un EventListener Doctrine `prePersist`) à la création d'un `Gym`. En complément — ou en alternative — la météo du jour de match via Open-Meteo (gratuit, sans clé) :

```php
$response = $this->client->request('GET', 'https://api.open-meteo.com/v1/forecast', [
    'query' => [
        'latitude' => $gym->getLat(), 'longitude' => $gym->getLon(),
        'daily' => 'temperature_2m_max,precipitation_probability_max',
        'timezone' => 'Europe/Paris',
    ],
]);
```

Pensez au composant Cache pour ne pas re-géocoder ou re-demander la météo à chaque affichage.

## 3.7 Formulaires dynamiques (Form Events)

Cas concret : dans le formulaire de réservation, le champ **"Catégorie de billet"** dépend du match sélectionné (chaque match a ses propres tarifs).

```php
// src/Form/ReservationType.php
public function buildForm(FormBuilderInterface $builder, array $options): void
{
    $builder
        ->add('game', EntityType::class, [
            'class' => Game::class,
            'choice_label' => fn (Game $g) => sprintf('%s vs %s — %s',
                $g->getHomeTeam()->getName(), $g->getAwayTeam()->getName(),
                $g->getPlayedAt()->format('d/m/Y H:i')),
        ])
        ->add('quantity', IntegerType::class, ['attr' => ['min' => 1, 'max' => 6]]);

    $formModifier = function (FormInterface $form, ?Game $game) {
        $categories = $game?->getTicketCategories() ?? [];
        $form->add('ticketCategory', EntityType::class, [
            'class' => TicketCategory::class,
            'choices' => $categories,
            'choice_label' => fn (TicketCategory $c) => sprintf('%s — %s €', $c->getLabel(), $c->getPrice()),
        ]);
    };

    // À l'affichage initial (édition d'une réservation existante)
    $builder->addEventListener(FormEvents::PRE_SET_DATA,
        fn (FormEvent $e) => $formModifier($e->getForm(), $e->getData()?->getGame())
    );

    // Quand l'utilisateur change de match (soumission)
    $builder->get('game')->addEventListener(FormEvents::POST_SUBMIT,
        fn (FormEvent $e) => $formModifier($e->getForm()->getParent(), $e->getForm()->getData())
    );
}
```

Côté front, un petit fetch JS (ou un Live Component Symfony UX) recharge le formulaire quand le `<select>` du match change.

## 3.8 Repositories & QueryBuilder (anti N+1)

Le problème N+1 : afficher 50 matchs et accéder à `game.homeTeam.name` dans Twig = 1 + 50 requêtes (voire plus avec awayTeam et gym). Solution : jointures avec `addSelect`.

```php
// src/Repository/GameRepository.php
public function findUpcomingWithDetails(?Team $team = null, ?Competition $competition = null): array
{
    $qb = $this->createQueryBuilder('g')
        ->addSelect('ht', 'at', 'gym', 'c')        // hydrate tout en UNE requête
        ->join('g.homeTeam', 'ht')
        ->join('g.awayTeam', 'at')
        ->join('g.gym', 'gym')
        ->leftJoin('g.competition', 'c')
        ->where('g.playedAt > :now')
        ->setParameter('now', new \DateTimeImmutable())
        ->orderBy('g.playedAt', 'ASC');

    if ($team) {
        $qb->andWhere('g.homeTeam = :team OR g.awayTeam = :team')
           ->setParameter('team', $team);
    }
    if ($competition) {
        $qb->andWhere('g.competition = :comp')->setParameter('comp', $competition);
    }

    return $qb->getQuery()->getResult();
}
```

Et le calcul performant des places restantes :

```php
// src/Repository/ReservationRepository.php
public function countReservedSeats(Game $game): int
{
    return (int) $this->createQueryBuilder('r')
        ->select('COALESCE(SUM(r.quantity), 0)')
        ->where('r.game = :game')
        ->andWhere('r.status != :cancelled')
        ->setParameter('game', $game)
        ->setParameter('cancelled', Reservation::STATUS_CANCELLED)
        ->getQuery()
        ->getSingleScalarResult();
}
```

Vérifiez dans le **Profiler Symfony** (barre en bas des pages en dev, onglet Doctrine) que le nombre de requêtes chute bien.

## 3.9 Twig : héritage, blocs, filtre personnalisé

```twig
{# templates/base.html.twig #}
<!DOCTYPE html>
<html>
<head><title>{% block title %}HoopSeat{% endblock %}</title></head>
<body>
    {% include 'partials/_navbar.html.twig' %}
    <main>{% block body %}{% endblock %}</main>
    {% include 'partials/_footer.html.twig' %}
</body>
</html>
```

**Filtres personnalisés** (exigés par le sujet) — un formatage de prix et un affichage de score très "basket" :

```php
// src/Twig/AppExtension.php
class AppExtension extends AbstractExtension
{
    public function getFilters(): array
    {
        return [
            new TwigFilter('price', $this->formatPrice(...)),
            new TwigFilter('score', $this->formatScore(...)),
        ];
    }

    public function formatPrice(float $amount): string
    {
        return $amount == 0 ? 'Gratuit' : number_format($amount, 2, ',', ' ') . ' €';
    }

    public function formatScore(Game $game): string
    {
        if ($game->getHomeScore() === null) {
            return 'À venir — ' . $game->getPlayedAt()->format('d/m à H\hi');
        }
        return sprintf('%d – %d', $game->getHomeScore(), $game->getAwayScore());
    }
}
```

Usage : `{{ category.price|price }}` → `5,00 €` ou `Gratuit` ; `{{ game|score }}` → `78 – 65`.

## 3.10 Interface d'administration (EasyAdmin)

```bash
composer require easycorp/easyadmin-bundle
php bin/console make:admin:dashboard
php bin/console make:admin:crud     # répéter pour Club, Gym, Competition, Game...
```

Sécurisez le dashboard avec `#[IsGranted('ROLE_ADMIN')]` + la règle `access_control`. Sur la page d'accueil du dashboard, affichez des stats parlantes : nombre de clubs en attente de validation, taux de remplissage moyen des salles, top 5 des matchs les plus réservés (via vos méthodes Repository).

## 3.11 Fixtures réalistes

```bash
composer require --dev orm-fixtures fakerphp/faker
```

```php
// src/DataFixtures/AppFixtures.php
public function load(ObjectManager $manager): void
{
    $faker = \Faker\Factory::create('fr_FR');

    // Comptes de test (à documenter dans le README !)
    $admin = new Admin();
    $admin->setEmail('admin@hoopseat.fr')
          ->setPassword($this->hasher->hashPassword($admin, 'admin1234'))
          ->setRoles(['ROLE_ADMIN']);
    $manager->persist($admin);

    // Clubs avec des noms crédibles de basket amateur
    $suffixes = ['Basket Club', 'BC', 'Étoile Sportive', 'AS', 'Élan'];
    $managers = []; $teams = [];

    for ($i = 0; $i < 15; $i++) {
        $cm = new ClubManager();
        $cm->setEmail("manager$i@hoopseat.fr")
           ->setPassword($this->hasher->hashPassword($cm, 'manager1234'))
           ->setRoles(['ROLE_MANAGER']);
        $manager->persist($cm);

        $club = new Club();
        $club->setName($faker->city() . ' ' . $faker->randomElement($suffixes))
             ->setManager($cm);
        $manager->persist($club);

        foreach (['Seniors M', 'Seniors F', 'U18'] as $label) {
            $team = new Team();
            $team->setName($label)->setClub($club);
            $manager->persist($team);
            $teams[] = $team;
        }
    }

    // Matchs sur les 3 prochains mois
    for ($i = 0; $i < 60; $i++) {
        [$home, $away] = $faker->randomElements($teams, 2);
        $game = new Game();
        $game->setHomeTeam($home)->setAwayTeam($away)
             ->setPlayedAt(\DateTimeImmutable::createFromMutable(
                 $faker->dateTimeBetween('now', '+3 months')));

        foreach ([['Plein tarif', 8], ['Tarif réduit', 5], ['Licencié', 3], ['-12 ans', 0]] as [$label, $price]) {
            $cat = (new TicketCategory())->setLabel($label)->setPrice($price)->setGame($game);
            $manager->persist($cat);
        }
        $manager->persist($game);
    }

    $manager->flush();
}
```

(Complétez avec les Gyms — capacité entre 100 et 400 places —, les Competitions, les Fans et les Reservations sur le même principe.)

## 3.12 Tests

**Test unitaire** (sans base de données, rapide) — LE test métier de HoopSeat :

```php
// tests/Unit/GameTest.php
class GameTest extends TestCase
{
    public function testRemainingSeatsDecreasesWithReservations(): void
    {
        $gym = (new Gym())->setCapacity(200);
        $game = (new Game())->setGym($gym);

        $game->addReservation((new Reservation())->setQuantity(4)->setStatus(Reservation::STATUS_CONFIRMED));
        $game->addReservation((new Reservation())->setQuantity(2)->setStatus(Reservation::STATUS_CANCELLED));

        $this->assertSame(196, $game->getRemainingSeats()); // l'annulée ne compte pas
    }

    public function testReservationTotalPrice(): void
    {
        $cat = (new TicketCategory())->setPrice(5.0);
        $reservation = (new Reservation())->setTicketCategory($cat)->setQuantity(3);

        $this->assertSame(15.0, $reservation->getTotalPrice());
    }
}
```

**Test fonctionnel** (WebTestCase, scénario de connexion) :

```php
// tests/Functional/LoginTest.php
class LoginTest extends WebTestCase
{
    public function testFanCanLogIn(): void
    {
        $client = static::createClient();
        $client->request('GET', '/login');
        self::assertResponseIsSuccessful();

        $client->submitForm('Se connecter', [
            '_username' => 'fan@hoopseat.fr',
            '_password' => 'fan1234',
        ]);

        self::assertResponseRedirects('/');
        $client->followRedirect();
        self::assertSelectorTextContains('nav', 'Déconnexion');
    }
}
```

> Les tests fonctionnels utilisent une base dédiée : `php bin/console doctrine:database:create --env=test` puis chargez les fixtures en env test. Le bundle `dama/doctrine-test-bundle` (rollback automatique entre tests) est un excellent réflexe.

## 3.13 Pipeline CI (GitHub Actions)

```yaml
# .github/workflows/ci.yml
name: CI
on: [push, pull_request]

jobs:
  tests:
    runs-on: ubuntu-latest
    services:
      postgres:
        image: postgres:16
        env: { POSTGRES_PASSWORD: app, POSTGRES_DB: app_test }
        ports: ['5432:5432']
    steps:
      - uses: actions/checkout@v4

      - uses: shivammathur/setup-php@v2
        with: { php-version: '8.3', extensions: 'pdo_pgsql, intl' }

      - run: composer install --prefer-dist --no-progress

      # 1. Linters Symfony
      - run: php bin/console lint:yaml config --parse-tags
      - run: php bin/console lint:twig templates
      - run: php bin/console lint:container

      # 2. Analyse statique
      - run: vendor/bin/phpstan analyse src --level=5

      # 3. Tests
      - run: php bin/console doctrine:database:create --env=test --if-not-exists
        env: { DATABASE_URL: "postgresql://postgres:app@127.0.0.1:5432/app_test" }
      - run: php bin/console doctrine:migrations:migrate -n --env=test
        env: { DATABASE_URL: "postgresql://postgres:app@127.0.0.1:5432/app_test" }
      - run: php bin/phpunit
        env: { DATABASE_URL: "postgresql://postgres:app@127.0.0.1:5432/app_test" }
```

Installez PHPStan : `composer require --dev phpstan/phpstan phpstan/phpstan-symfony phpstan/phpstan-doctrine`.

## 3.14 Points bonus faciles à décrocher (adaptés au sujet)

1. **Commande CLI** (le plus rapide, ~1h) : `make:command` → `app:games:close-expired` qui passe les matchs passés en statut "terminé" et libère les réservations non payées.
2. **Messenger asynchrone** (~2h) : les emails de billets partent en file d'attente (`MESSENGER_TRANSPORT_DSN=doctrine://default` + `messenger:consume async`). Argument : le fan ne doit pas attendre l'envoi du mail pour voir sa confirmation.
3. **Mercure** (le plus impressionnant en soutenance) : le compteur de **places restantes** se met à jour en direct sur la page du match quand quelqu'un d'autre réserve. Démo facile : deux navigateurs côte à côte.

---

# 4. Guide d'installation, de lancement et de test (pas à pas)

> Ce chapitre correspond au README.md que vous devrez livrer. Adaptez les noms à votre projet.

## 4.1 Prérequis

| Outil | Version | Vérification |
|---|---|---|
| PHP | ≥ 8.2 (extensions : intl, pdo_pgsql ou pdo_mysql, xml, mbstring) | `php -v` |
| Composer | ≥ 2.x | `composer -V` |
| Symfony CLI | dernière | `symfony -v` |
| Docker + Docker Compose | (optionnel mais recommandé) | `docker -v` |

**Installation des prérequis (Windows)** : PHP via Laragon/XAMPP ou php.net, puis Composer et Symfony CLI depuis leurs sites officiels. Sous WSL2 (recommandé), Linux ou macOS :

```bash
curl -sS https://get.symfony.com/cli/installer | bash
```

## 4.2 Création du projet (première fois uniquement)

```bash
symfony new hoopseat --webapp --version="7.2.*"
cd hoopseat
code .        # ouvre le projet dans VS Code
```

L'option `--webapp` installe d'emblée : Doctrine, Twig, Security, Mailer, Form, Validator, Profiler.

## 4.3 Base de données et services avec Docker

Créez `compose.yaml` à la racine (souvent déjà généré par Symfony) :

```yaml
services:
  database:
    image: postgres:16-alpine
    environment:
      POSTGRES_DB: app
      POSTGRES_USER: app
      POSTGRES_PASSWORD: "!ChangeMe!"
    ports: ["5432:5432"]
    volumes: ["db_data:/var/lib/postgresql/data"]

  mailer:
    image: axllent/mailpit
    ports: ["1025:1025", "8025:8025"]   # 8025 = interface web des mails

volumes:
  db_data:
```

```bash
docker compose up -d          # monte les conteneurs
docker compose ps             # vérifie qu'ils tournent
```

Puis créez `.env.local` (jamais commité) :

```env
DATABASE_URL="postgresql://app:!ChangeMe!@127.0.0.1:5432/app?serverVersion=16&charset=utf8"
MAILER_DSN="smtp://localhost:1025"
```

## 4.4 Installation du projet (procédure pour un correcteur / nouveau développeur)

```bash
# 1. Cloner le dépôt
git clone https://github.com/votre-compte/hoopseat.git
cd hoopseat

# 2. Installer les dépendances PHP
composer install

# 3. Monter les conteneurs (BDD + mails)
docker compose up -d

# 4. Créer la base et exécuter les migrations
php bin/console doctrine:database:create --if-not-exists
php bin/console doctrine:migrations:migrate -n

# 5. Charger les fixtures (jeu de données de test)
php bin/console doctrine:fixtures:load -n

# 6. Lancer le serveur de développement
symfony serve -d
```

L'application est disponible sur **https://localhost:8000**.
Les emails envoyés (billets, confirmations) sont visibles sur **http://localhost:8025** (Mailpit).

## 4.5 Comptes de test (à lister dans votre README)

| Rôle | Email | Mot de passe |
|---|---|---|
| ROLE_ADMIN | admin@hoopseat.fr | admin1234 |
| ROLE_MANAGER | manager0@hoopseat.fr | manager1234 |
| ROLE_USER | fan@hoopseat.fr | fan1234 |

## 4.6 Commandes utiles au quotidien

```bash
symfony serve -d                  # démarrer le serveur (en arrière-plan)
symfony server:stop               # l'arrêter
symfony server:log                # voir les logs

php bin/console make:entity            # créer/modifier une entité
php bin/console make:migration         # générer une migration après modif d'entité
php bin/console doctrine:migrations:migrate -n
php bin/console doctrine:fixtures:load -n   # ⚠️ vide la base et recharge

php bin/console debug:router           # lister toutes les routes
php bin/console debug:container        # lister les services
php bin/console cache:clear
```

## 4.7 Lancer les tests

```bash
# 1. Préparer la base de test (une seule fois)
php bin/console doctrine:database:create --env=test --if-not-exists
php bin/console doctrine:migrations:migrate -n --env=test
php bin/console doctrine:fixtures:load -n --env=test

# 2. Exécuter toute la suite
php bin/phpunit

# 3. Un fichier ou un test précis
php bin/phpunit tests/Unit/GameTest.php
php bin/phpunit --filter testFanCanLogIn
```

## 4.8 Vérifier la qualité localement (avant chaque push)

```bash
php bin/console lint:yaml config --parse-tags
php bin/console lint:twig templates
php bin/console lint:container
vendor/bin/phpstan analyse src --level=5
php bin/phpunit
```

Astuce : créez un script `composer check` dans `composer.json` qui enchaîne ces 5 commandes.

## 4.9 Déploiement (exemple avec Render, gratuit)

1. Poussez le code sur GitHub.
2. Sur render.com : *New → Web Service* → connectez le dépôt.
3. Environnement : Docker (`Dockerfile` PHP-FPM + Caddy, ou image `dunglas/frankenphp`).
4. Créez une base PostgreSQL managée Render et copiez son `DATABASE_URL` dans les variables d'environnement du service, avec `APP_ENV=prod` et `APP_SECRET`.
5. Commande de post-déploiement : `php bin/console doctrine:migrations:migrate -n`.

Alternatives : Platform.sh (intégration Symfony native), Clever Cloud, ou un VPS (Nginx + PHP-FPM).

---

# 5. Checklist finale avant la soutenance

- [ ] Les 14 entités et l'héritage STI (Fan/ClubManager/Admin) visibles dans le MCD **et** dans le code
- [ ] 2 MtM (Fan↔Team, Competition↔Team) + 13 MtO/OtM vérifiables dans les migrations
- [ ] Login/logout fonctionnels, mots de passe hachés (vérifier en base !)
- [ ] 3 rôles + GameVoter démontrables en live : se connecter en manager A et tenter de modifier un match du club B → accès refusé
- [ ] La jauge fonctionne : réserver jusqu'à remplir une petite salle → réservation bloquée
- [ ] `/api/v1/games` renvoie du JSON propre (tester au navigateur ou avec Postman)
- [ ] Le billet part par email à la réservation (montrer Mailpit)
- [ ] La carte/géocodage (ou la météo) s'affiche sur la page du match
- [ ] Le formulaire de réservation recharge bien les tarifs selon le match choisi
- [ ] Le Profiler montre peu de requêtes SQL sur le calendrier des matchs (anti-N+1 prouvé)
- [ ] 10+ pages Twig, filtres `|price` et `|score` visibles quelque part
- [ ] `php bin/phpunit` vert, pipeline CI vert (montrer l'onglet Actions)
- [ ] URL de production accessible
- [ ] README testé par quelqu'un qui n'a jamais installé le projet
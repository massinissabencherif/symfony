# Cahier des charges — HoopSeat

## 1. Présentation

**HoopSeat** est une plateforme de réservation de places pour les matchs de basket amateur
(championnats départementaux et régionaux). Les petits clubs n'ont aucun outil de billetterie :
les spectateurs ne savent ni quand jouent les équipes, ni s'il reste de la place dans les
gymnases (souvent 100 à 400 places).

HoopSeat permet :
- aux **responsables de club** de publier leurs matchs à domicile et de suivre leur taux de remplissage ;
- aux **fans** de suivre leurs équipes, réserver des places et recevoir leur billet par email ;
- à l'**administrateur** de valider les clubs et superviser la plateforme.

## 2. Rôles utilisateurs

| Rôle | Description | Hérite de |
|---|---|---|
| `ROLE_USER` (Fan) | Spectateur : parcourt les matchs, suit des équipes, réserve, annule ses propres réservations. | — |
| `ROLE_MANAGER` (ClubManager) | Responsable de club : gère ses matchs à domicile. | `ROLE_USER` |
| `ROLE_ADMIN` | Supervise la plateforme, valide les clubs, accède à toutes les statistiques. | `ROLE_MANAGER`, `ROLE_USER` |

La hiérarchie (`config/packages/security.yaml`) signifie qu'un manager a aussi les droits d'un
fan, et qu'un admin a tous les droits (utile pour la modération : un admin peut modifier
n'importe quel match, voir `GameVoter`).

## 3. Cas d'utilisation (Use Cases)

### 3.1 Fan (`ROLE_USER`)

| ID | Cas d'utilisation | Déclencheur | Résultat |
|---|---|---|---|
| UC-F01 | Créer un compte | Formulaire `/inscription` | Compte `Fan` créé, mot de passe haché, email de bienvenue envoyé, connexion automatique |
| UC-F02 | Se connecter / se déconnecter | `/login`, `/logout` | Session authentifiée via `AppAuthenticator` |
| UC-F03 | Consulter le calendrier des matchs | `/matchs` | Liste filtrable par équipe, compétition, ville |
| UC-F04 | Consulter le détail d'un match | `/matchs/{id}` | Score, tarifs, gymnase, météo du jour, places restantes |
| UC-F05 | Suivre / ne plus suivre une équipe | Bouton sur `/equipes/{id}` | Mise à jour de la relation ManyToMany `Fan↔Team` |
| UC-F06 | Réserver des places | Formulaire `/reservation/nouvelle` | Réservation créée **si la jauge du gymnase le permet**, sinon refus avec message explicite |
| UC-F07 | Consulter ses réservations | `/mon-compte/reservations` | Liste des réservations à venir avec référence |
| UC-F08 | Annuler une réservation | Bouton sur `/mon-compte/reservations` | Autorisé uniquement si le fan est propriétaire **et** le match n'a pas encore eu lieu (`ReservationVoter`) |
| UC-F09 | Recevoir ses emails transactionnels | Automatique (inscription, réservation) | Email de bienvenue / billet avec référence, envoyés de façon asynchrone (Messenger) |

### 3.2 Responsable de club (`ROLE_MANAGER`)

| ID | Cas d'utilisation | Déclencheur | Résultat |
|---|---|---|---|
| UC-M01 | Consulter ses matchs | `/manager/matchs` | Liste des matchs à domicile de ses équipes |
| UC-M02 | Créer un match à domicile | `/manager/matchs/nouveau` | Match créé pour une des équipes de son club, avec catégories de billets |
| UC-M03 | Modifier un match | `/manager/matchs/{id}/modifier` | Autorisé uniquement si le match appartient à son club (`GameVoter::EDIT`) |
| UC-M04 | Supprimer un match | Bouton sur `/manager/matchs` | Autorisé uniquement si le match lui appartient **et** n'a aucune réservation (`GameVoter::DELETE`) |

### 3.3 Administrateur (`ROLE_ADMIN`)

| ID | Cas d'utilisation | Déclencheur | Résultat |
|---|---|---|---|
| UC-A01 | Consulter le dashboard | `/admin` | Clubs en attente de validation, taux de remplissage moyen, top 5 des matchs les plus réservés |
| UC-A02 | Gérer les clubs | `/admin/club` (EasyAdmin) | CRUD complet + validation d'un club |
| UC-A03 | Gérer équipes, gymnases, compétitions, matchs | `/admin/{team,gym,competition,game}` | CRUD complet sur toutes les entités de référence |
| UC-A04 | Modérer n'importe quel match | `/manager/matchs/{id}/modifier` | Accès accordé sur tous les clubs via `GameVoter` (bypass de la règle "son club uniquement") |

## 4. Règles métier notables

- **Jauge de salle** : une réservation est refusée dès que `quantité demandée > places restantes`
  (`Game::getRemainingSeats()`, testé unitairement dans `tests/Unit/GameTest.php`).
- **Piège de nommage** : l'entité représentant un match s'appelle `Game`, jamais `Match` — mot
  réservé de PHP 8 (expression `match`) et de MySQL.
- **Table `user`** : renommée `app_user`, `user` étant un mot réservé PostgreSQL (a provoqué un
  bug réel en cours de développement, corrigé en ajoutant `#[ORM\Table(name: 'app_user')]`).

## 5. Exigences non-fonctionnelles

- **Sécurité** : mots de passe hachés (`UserPasswordHasherInterface`), CSRF activé sur tous les
  formulaires, contrôle d'accès par `access_control` + Voters pour les autorisations fines.
- **Performance** : les listes de matchs sont chargées via `GameRepository::findUpcomingWithDetails()`
  qui hydrate `homeTeam`/`awayTeam`/`gym`/`competition` en une seule requête (anti N+1).
- **Résilience** : les appels aux API externes (géocodage, météo) sont encapsulés avec capture
  large des exceptions HTTP (`ExceptionInterface`) pour ne jamais casser une page si le service
  tiers est indisponible ou renvoie une erreur.
- **Qualité** : PHPStan niveau 5 sans erreur, 20 tests (unitaires + fonctionnels), pipeline CI
  GitHub Actions à chaque push.

Voir aussi [`MCD.md`](MCD.md) pour le modèle de données et [`GUIDE_PROJET.md`](GUIDE_PROJET.md)
pour le détail technique de chaque brique (Doctrine, Sécurité, API, Mailer...).

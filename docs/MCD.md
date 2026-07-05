# Modèle Conceptuel de Données — HoopSeat

14 entités, héritage STI sur `User`, 2 relations ManyToMany, 13 relations ManyToOne/OneToMany.

Ce diagramme est au format [Mermaid](https://mermaid.js.org/syntax/classDiagram.html) — GitHub le
rend nativement dans l'aperçu de ce fichier (aucun outil externe nécessaire).

```mermaid
classDiagram
    class User {
        <<abstract STI>>
        +int id
        +string email
        +string[] roles
        +string password
        +string firstName
        +string lastName
        +DateTimeImmutable createdAt
    }
    class Fan {
        +Collection~Team~ followedTeams
        +Collection~Reservation~ reservations
    }
    class ClubManager {
        +string ffbbLicense
        +Collection~Club~ clubs
    }
    class Admin

    User <|-- Fan
    User <|-- ClubManager
    User <|-- Admin

    class Club {
        +int id
        +string name
        +string city
        +bool validated
        +DateTimeImmutable createdAt
    }
    class Team {
        +int id
        +string name
    }
    class Player {
        +int id
        +string firstName
        +string lastName
        +int jerseyNumber
        +string position
    }
    class Gym {
        +int id
        +string name
        +string address
        +string city
        +int capacity
        +float lat
        +float lon
    }
    class Competition {
        +int id
        +string name
        +string season
    }
    class Game {
        +int id
        +DateTimeImmutable playedAt
        +int homeScore
        +int awayScore
        +string status
        +getRemainingSeats() int
    }
    class TicketCategory {
        +int id
        +string label
        +float price
    }
    class Reservation {
        +int id
        +string reference
        +int quantity
        +string status
        +DateTimeImmutable createdAt
        +getTotalPrice() float
    }
    class Payment {
        +int id
        +float amount
        +string method
        +DateTimeImmutable paidAt
    }
    class Notification {
        +int id
        +string message
        +bool read
        +DateTimeImmutable createdAt
    }

    User "1" --> "*" Notification : notifications
    ClubManager "1" --> "*" Club : clubs
    Club "1" --> "*" Team : teams
    Team "1" --> "*" Player : players
    Team "1" --> "*" Game : homeGames
    Team "1" --> "*" Game : awayGames
    Gym "1" --> "*" Game : games
    Competition "1" --> "*" Game : games
    Game "1" --> "*" TicketCategory : ticketCategories
    Game "1" --> "*" Reservation : reservations
    Fan "1" --> "*" Reservation : reservations
    Reservation "*" --> "1" TicketCategory : ticketCategory
    Reservation "1" --> "*" Payment : payments
    Fan "*" --> "*" Team : followedTeams
    Competition "*" --> "*" Team : teams
```

## Détail des relations

| # | Relation | Type | Détail |
|---|---|---|---|
| 1 | `User` → `Fan` / `ClubManager` / `Admin` | **Héritage STI** | Une seule table `app_user`, colonne discriminante `discr` |
| 2 | `Fan` ↔ `Team` | **ManyToMany** | Équipes suivies (table `fan_team`) |
| 3 | `Competition` ↔ `Team` | **ManyToMany** | Équipes engagées dans une compétition (table `competition_team`) |
| 4 | `ClubManager` → `Club` | ManyToOne/OneToMany | Un manager gère plusieurs clubs |
| 5 | `Club` → `Team` | ManyToOne/OneToMany | Un club a plusieurs équipes |
| 6 | `Team` → `Player` | ManyToOne/OneToMany | Un effectif par équipe |
| 7 | `Team` → `Game` (homeTeam) | ManyToOne/OneToMany | Matchs joués à domicile |
| 8 | `Team` → `Game` (awayTeam) | ManyToOne/OneToMany | Matchs joués à l'extérieur (2ᵉ ManyToOne vers `Team`) |
| 9 | `Gym` → `Game` | ManyToOne/OneToMany | Un gymnase accueille plusieurs matchs |
| 10 | `Competition` → `Game` | ManyToOne/OneToMany | Les matchs d'une compétition |
| 11 | `Game` → `TicketCategory` | ManyToOne/OneToMany | Tarifs propres à chaque match |
| 12 | `Game` → `Reservation` | ManyToOne/OneToMany | Réservations pour un match |
| 13 | `Fan` → `Reservation` | ManyToOne/OneToMany | Réservations d'un fan |
| 14 | `TicketCategory` → `Reservation` | ManyToOne/OneToMany | Catégorie choisie |
| 15 | `Reservation` → `Payment` | ManyToOne/OneToMany | Paiement(s) d'une réservation |
| 16 | `User` → `Notification` | ManyToOne/OneToMany | Notifications d'un utilisateur |

> 13 relations ManyToOne/OneToMany distinctes (hors STI et ManyToMany), pour un minimum exigé de 8.

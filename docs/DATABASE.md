# Database design

MySQL / MariaDB, `utf8mb4`. Nine application tables plus Laravel's own infrastructure tables
(`cache`, `jobs`, `sessions`, `personal_access_tokens`). All foreign keys are enforced by the
database; deletions are restricted or cascaded explicitly.

## Entity relationship diagram

```mermaid
erDiagram
    USERS ||--o{ SHIPMENTS : "customer_id"
    USERS ||--o{ SHIPMENTS : "created_by"
    USERS ||--o{ TRACKING_EVENTS : "created_by"
    USERS ||--o{ SHIPMENT_EXCEPTIONS : "reported_by / resolved_by"
    USERS ||--o{ NOTIFICATIONS : receives
    USERS ||--o{ AUDIT_LOGS : performs
    USERS ||--o{ PERSONAL_ACCESS_TOKENS : owns

    CARRIERS ||--o{ SHIPMENTS : hauls
    LOCATIONS ||--o{ SHIPMENTS : "origin / destination"
    LOCATIONS ||--o{ TRACKING_EVENTS : "location_id"

    SHIPMENTS ||--o{ SHIPMENT_ITEMS : contains
    SHIPMENTS ||--o{ TRACKING_EVENTS : "history"
    SHIPMENTS ||--o{ SHIPMENT_EXCEPTIONS : "issues"
    SHIPMENTS ||--o{ NOTIFICATIONS : "about"

    USERS {
        bigint id PK
        string name
        string email UK
        string password "bcrypt"
        string role "admin|operator|customer"
        string company
        string phone
        boolean is_active
        timestamp last_login_at
        timestamp email_verified_at
        timestamps
    }

    CARRIERS {
        bigint id PK
        string name UK
        string code UK
        string contact_person
        string contact_email
        string contact_phone
        string tracking_url
        boolean is_active
        timestamps
    }

    LOCATIONS {
        bigint id PK
        string name
        string code UK
        string type "port|airport|warehouse|city"
        string city
        string country
        char country_code
        decimal latitude
        decimal longitude
        string timezone
        timestamps
    }

    SHIPMENTS {
        bigint id PK
        string shipment_number UK
        bigint customer_id FK
        bigint carrier_id FK
        bigint origin_location_id FK
        bigint destination_location_id FK
        string cargo_type
        decimal weight_kg
        decimal volume_cbm
        datetime expected_departure
        datetime expected_arrival
        datetime estimated_arrival
        datetime actual_arrival
        string current_status
        decimal current_latitude
        decimal current_longitude
        text notes
        bigint created_by FK
        timestamps
        timestamp deleted_at "soft delete"
    }

    SHIPMENT_ITEMS {
        bigint id PK
        bigint shipment_id FK
        string description
        int quantity
        decimal weight_kg
        decimal declared_value_usd
        timestamps
    }

    TRACKING_EVENTS {
        bigint id PK
        bigint shipment_id FK
        string status
        bigint location_id FK
        string location_name
        decimal latitude
        decimal longitude
        datetime event_time
        text description
        boolean is_exception
        bigint created_by FK
        timestamps
    }

    SHIPMENT_EXCEPTIONS {
        bigint id PK
        bigint shipment_id FK
        string type
        string severity
        string status
        text description
        datetime detected_at
        datetime resolved_at
        bigint reported_by FK
        bigint resolved_by FK
        text resolution_notes
        timestamps
    }

    NOTIFICATIONS {
        bigint id PK
        bigint user_id FK
        string title
        text message
        string type
        bigint shipment_id FK
        timestamp read_at
        timestamps
    }

    AUDIT_LOGS {
        bigint id PK
        bigint user_id FK
        string action
        string entity_type
        bigint entity_id
        text description
        json old_values
        json new_values
        string ip_address
        string user_agent
        timestamp created_at
    }
```

## Data dictionary

### users

| Column | Type | Null | Notes |
| ------ | ---- | ---- | ----- |
| id | bigint unsigned | no | PK |
| name | varchar(255) | no | |
| email | varchar(255) | no | unique |
| email_verified_at | timestamp | yes | |
| password | varchar(255) | no | Bcrypt hash; never exposed by resources |
| role | varchar(20) | no | `admin`, `operator`, `customer`; indexed; default `customer` |
| company | varchar(255) | yes | Shown for customers |
| phone | varchar(30) | yes | |
| is_active | boolean | no | Inactive users cannot log in (web or API) |
| last_login_at | timestamp | yes | Updated on every successful login |
| remember_token | varchar(100) | yes | |
| created_at / updated_at | timestamp | no | |

### carriers

| Column | Type | Null | Notes |
| ------ | ---- | ---- | ----- |
| id | bigint unsigned | no | PK |
| name | varchar(255) | no | unique |
| code | varchar(20) | no | unique, `[A-Za-z0-9_-]` |
| contact_person / contact_email / contact_phone | varchar | yes | |
| tracking_url | varchar(255) | yes | Public tracking page |
| is_active | boolean | no | Default true; only active carriers can be assigned |
| created_at / updated_at | timestamp | no | |

### locations

| Column | Type | Null | Notes |
| ------ | ---- | ---- | ----- |
| id | bigint unsigned | no | PK |
| name | varchar(255) | no | e.g. "Port of Rotterdam" |
| code | varchar(20) | no | unique UN/LOCODE-style code |
| type | varchar(20) | no | `port`, `airport`, `warehouse`, `city` |
| city / country | varchar | no | |
| country_code | char(2) | no | ISO-3166 alpha-2 |
| latitude | decimal(10,7) | yes | Filled by geocoding or manually |
| longitude | decimal(10,7) | yes | Required together with latitude |
| timezone | varchar(64) | yes | IANA name |
| created_at / updated_at | timestamp | no | Index on `(country_code, city)` |

### shipments

| Column | Type | Null | Notes |
| ------ | ---- | ---- | ----- |
| id | bigint unsigned | no | PK |
| shipment_number | varchar(30) | no | unique; `SHP-YYYYMM-####` generated by `ShipmentService` |
| customer_id | bigint | no | FK users, restrict on delete |
| carrier_id | bigint | no | FK carriers, restrict |
| origin_location_id / destination_location_id | bigint | no | FK locations; must differ |
| cargo_type | varchar(40) | no | Key of `config('cargotrace.cargo_types')` |
| weight_kg | decimal(10,2) | no | |
| volume_cbm | decimal(10,3) | yes | |
| expected_departure / expected_arrival | datetime | no | Plan |
| estimated_arrival | datetime | yes | Updated from tracking events |
| actual_arrival | datetime | yes | Stamped when DELIVERED |
| current_status | varchar(20) | no | Default `CREATED`; indexed |
| current_latitude / current_longitude | decimal(10,7) | yes | Latest known position |
| notes | text | yes | |
| created_by | bigint | yes | FK users, null on delete |
| created_at / updated_at | timestamp | no | |
| deleted_at | timestamp | yes | Soft delete ("archive") |

Indexes: `(customer_id, current_status)`, `(carrier_id, current_status)`, `expected_arrival`.

### shipment_items

| Column | Type | Null | Notes |
| ------ | ---- | ---- | ----- |
| id | bigint unsigned | no | PK |
| shipment_id | bigint | no | FK shipments, cascade delete |
| description | varchar(255) | no | |
| quantity | int unsigned | no | Default 1 |
| weight_kg | decimal(10,2) | yes | |
| declared_value_usd | decimal(12,2) | yes | |
| created_at / updated_at | timestamp | no | |

### tracking_events

| Column | Type | Null | Notes |
| ------ | ---- | ---- | ----- |
| id | bigint unsigned | no | PK |
| shipment_id | bigint | no | FK shipments, cascade delete |
| status | varchar(20) | no | Status **at** this event |
| location_id | bigint | yes | FK locations, null on delete |
| location_name | varchar(255) | yes | Free-text fallback |
| latitude / longitude | decimal(10,7) | yes | Optional precise position |
| event_time | datetime | no | Chronological, enforced by service |
| description | text | yes | |
| is_exception | boolean | no | Reserved flag |
| created_by | bigint | yes | FK users |
| created_at / updated_at | timestamp | no | Append-only: no update/delete path |

Index: `(shipment_id, event_time)`.

### shipment_exceptions

| Column | Type | Null | Notes |
| ------ | ---- | ---- | ----- |
| id | bigint unsigned | no | PK |
| shipment_id | bigint | no | FK shipments, cascade delete |
| type | varchar(40) | no | `CUSTOMS_HOLD`, `WEATHER_DELAY`, `PORT_CONGESTION`, `DAMAGED`, `MISROUTED`, `DOCUMENTATION_ISSUE` |
| severity | varchar(20) | no | `LOW`, `MEDIUM`, `HIGH`, `CRITICAL` |
| status | varchar(20) | no | `OPEN`, `INVESTIGATING`, `RESOLVED` |
| description | text | no | |
| detected_at | datetime | no | ≤ now |
| resolved_at | datetime | yes | Stamped on resolution |
| reported_by / resolved_by | bigint | yes | FK users |
| resolution_notes | text | yes | Required to resolve |
| created_at / updated_at | timestamp | no | |

Indexes: `(shipment_id, status)`, `(status, severity)`.

### notifications

| Column | Type | Null | Notes |
| ------ | ---- | ---- | ----- |
| id | bigint unsigned | no | PK |
| user_id | bigint | no | FK users, cascade delete |
| title | varchar(255) | no | |
| message | text | no | Plain text, escaped on render |
| type | varchar(20) | no | `info`, `success`, `warning`, `danger` |
| shipment_id | bigint | yes | FK shipments, null on delete |
| read_at | timestamp | yes | Null = unread |
| created_at / updated_at | timestamp | no | Index `(user_id, read_at)` |

### audit_logs

| Column | Type | Null | Notes |
| ------ | ---- | ---- | ----- |
| id | bigint unsigned | no | PK |
| user_id | bigint | yes | FK users, null on delete (history survives user removal) |
| action | varchar(80) | no | e.g. `shipment.created`, `tracking.created`, `exception.resolved`, `auth.login` |
| entity_type | varchar(80) | no | Model class |
| entity_id | bigint unsigned | yes | |
| description | text | no | Human-readable summary |
| old_values / new_values | json | yes | Diff of changed fields |
| ip_address | varchar(45) | yes | IPv4/IPv6 |
| user_agent | varchar(255) | yes | |
| created_at | timestamp | no | |

Indexes: `action`, `entity_type`, `(entity_type, entity_id)`.

## Seed data ("one world")

`php artisan migrate:fresh --seed` builds a coherent scenario:

- **9 users** — 1 admin, 2 operators, 6 customers.
- **4 carriers** — Nusantara Ocean Lines, Meridian Freight, StraitsLink Shipping, EuroBridge Logistics.
- **16 locations** — ports and warehouses across ID, SG, MY, VN, LK, EG, NL, DE, BE, ES, IT, FR.
- **26 shipments** across all five statuses, with realistic cargo, routes and dates.
- **130+ tracking events** forming chronological histories.
- **7 exceptions** covering every type/status combination.
- **38 notifications** and **65 audit log entries** produced by the seeded actions.

The figures above are what the seeder produces on a fresh database; the dashboard adapts
automatically if you add or archive records during a demo.

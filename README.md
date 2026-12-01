# CargoTrace — Global Shipment Visibility & Tracking Platform

CargoTrace is a Laravel 12 web application and REST API for a freight-forwarding company that
moves cargo along a Southeast Asia → Europe corridor. It gives operations staff a single register
of every shipment, gives customers a live view of their own cargo, and enforces the shipment
lifecycle (CREATED → BOOKED → PICKED_UP → IN_TRANSIT → DELIVERED) on the server rather than in
the browser.

Built as the final project (UAS) for **Web Programming 2**, following the official project brief.

**Live demo:** <https://cargotrace.free.nf> — REST API base: `https://cargotrace.free.nf/api`
Use the demo accounts below (password `password`); the deployment notes live in
[`deploy/infinityfree/README.md`](deploy/infinityfree/README.md).

---

## Table of contents

1. [Feature overview](#feature-overview)
2. [Technology stack](#technology-stack)
3. [Demo accounts](#demo-accounts)
4. [How the business rules are enforced](#how-the-business-rules-are-enforced)
5. [Local setup](#local-setup)
6. [Project structure](#project-structure)
7. [REST API](#rest-api)
8. [Tests](#tests)
9. [External services](#external-services)
10. [Documentation index](#documentation-index)
11. [Known limitations](#known-limitations)
12. [Attribution](#attribution)

---

## Feature overview

| Area | What is implemented |
| ---- | ------------------- |
| Authentication | Session login/logout for the web UI; Sanctum token register/login/logout/user for the API. Inactive accounts are rejected. Login throttling. |
| Roles | **Administrator** (everything), **Logistics Operator** (day-to-day tracking and exceptions), **Customer** (read-only, own shipments). Enforced with route middleware *and* policies, so web and API share the same rules. |
| Dashboards | Role-aware dashboard: KPI cards (total, in transit, delayed, open exceptions, on-time rate, average delay), a live network map of every active shipment (origin, last known position, planned route, delay pulse), shipment intake line chart, status doughnut, carrier workload bars, recent shipments, open exceptions. |
| Shipment management | Create/edit/archive shipments with customers, carriers, origin/destination, cargo details and line items. Shipment numbers are generated automatically (`SHP-YYYYMM-####`). |
| Status management | Lifecycle transitions are validated server-side; status can never be mass-assigned. Every transition writes an append-only tracking event. |
| Tracking & history | Timeline of tracking events per shipment (oldest first), waypoint events without a status change, map of the route and current position. Events are append-only and chronological. |
| Map | Leaflet + OpenStreetMap: origin, waypoints, current position (pulsing marker), destination and the route polyline. |
| ETA & delay | Deterministic ETA engine. Effective arrival = actual, else estimated, else now. Tiers: On Time / Low (≤6 h) / Medium (≤24 h) / High (>24 h) with a 12 h on-time tolerance for KPIs. |
| Exceptions | Report issues (customs hold, weather, port congestion, damage, misrouting, documentation) with severity and status OPEN → INVESTIGATING → RESOLVED. Resolution notes are mandatory. |
| Search & filtering | Server-side search, status/carrier/delay/date filters, sorting, and pagination on shipments, exceptions, carriers, locations, users and audit logs. |
| Notifications | In-app notifications for customers and staff, unread counters, mark-one/mark-all-as-read. |
| Audit logs | Every sensitive action is recorded with actor, action, entity, old/new values, IP and user agent. Administrator-only page. |
| Reference data | Carriers and locations management (admin), readable by staff. |
| External APIs | Geocoding (OpenStreetMap Nominatim) and current weather (Open-Meteo, keyless). Both degrade gracefully when offline. |
| Security | Bcrypt hashing, CSRF on all forms, server-side validation everywhere, role middleware, policies, JSON error envelopes, escaped Blade output, no `.env` in git. |

## Technology stack

| Layer | Choice |
| ----- | ------ |
| Framework | Laravel 12.74 (PHP 8.2) |
| Front end | Blade templates, Tailwind CSS 4 (via `@tailwindcss/vite`), vanilla JS bundled by Vite 7 |
| Maps | Leaflet 1.9 + OpenStreetMap tiles |
| Charts | Chart.js 4 |
| Database | MySQL / MariaDB (XAMPP ships MariaDB 10.4) |
| API auth | Laravel Sanctum |
| Tests | PHPUnit 11 feature tests + Newman run of the Postman collection |

## Demo accounts

All demo accounts use the password **`password`**.

| Role | Email | Sees |
| ---- | ----- | ---- |
| Administrator | `admin@cargotrace.test` | Everything, including users and audit logs |
| Logistics Operator | `operator@cargotrace.test` | Dashboards, all shipments, tracking, exceptions, carriers, locations |
| Customer | `customer@cargotrace.test` | Only their own shipments and notifications |

The seeder builds one interconnected demo world: 9 users, 4 carriers, 16 locations, 26 shipments
spread across the five lifecycle states, 130+ tracking events, exceptions in every state, and
notifications/audit history generated from those actions.

## How the business rules are enforced

All guarantees live in `app/Services` and run inside database transactions with row locks:

1. **Lifecycle transitions** — `ShipmentStatus::allowedTransitions()` defines the only legal moves.
   `TrackingService::record()` rejects anything else with a 422 that names the allowed next status.
2. **Append-only tracking** — there is no update or delete path for tracking events.
3. **Chronology** — an event may not be older than the latest event, and a status change must be
   strictly later than the previous event.
4. **DELIVERED is terminal** — no further events are accepted; `actual_arrival` is stamped from the
   delivery event.
5. **Customer isolation** — `Shipment::scopeVisibleTo()` plus `ShipmentPolicy` mean a customer can
   only ever query and open their own shipments through web or API.
6. **Exceptions** — resolution requires notes; RESOLVED is terminal.
7. **Status cannot be mass-assigned** — shipments only change status through a validated tracking event.

## Local setup

Prerequisites: PHP 8.2+, Composer, Node.js 20+, MySQL/MariaDB (XAMPP is fine).

```bash
git clone https://github.com/jeyy-1/Cargo-trace-laravel.git cargotrace
cd cargotrace

composer install
npm install

cp .env.example .env          # Windows: copy .env.example .env
php artisan key:generate
```

Create a database and point `.env` at it:

```ini
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=cargotrace_uas
DB_USERNAME=root
DB_PASSWORD=
```

Then build the world and assets:

```bash
php artisan migrate:fresh --seed
npm run build            # or: npm run dev  (hot reload)
php artisan serve        # http://127.0.0.1:8000
```

Sign in at `http://127.0.0.1:8000/login`. The login page can fill demo credentials for you.

> The app is timezone-aware (`Asia/Jakarta` by default). Adjust `APP_TIMEZONE` in `.env` if needed.

## Project structure

```
app/
├── Enums/                     ShipmentStatus, DelayTier, ExceptionType/Severity/Status, UserRole
├── Http/
│   ├── Controllers/           Web controllers (one per resource)
│   ├── Controllers/Api/       API controllers (auth, shipments, exceptions, carriers, locations)
│   ├── Middleware/            role + active middleware
│   ├── Requests/              Form requests (validation + authorization)
│   └── Resources/             API resources (Shipment, TrackingEvent, Exception, ...)
├── Models/                    Eloquent models with relations and scopes
├── Policies/                  Authorization shared by web and API
└── Services/                  ShipmentService, TrackingService, EtaService, ExceptionService,
                               NotificationService, AuditService, GeocodingService, WeatherService
config/cargotrace.php          Delay thresholds, cargo types, external-service settings
database/
├── migrations/                All schema changes
├── factories/                 Model factories used by seeders and tests
└── seeders/                   Demo world (DatabaseSeeder)
docs/
├── API.md                     Endpoint reference
├── DATABASE.md                ERD + data dictionary
├── TESTING.md                 Test guide and verified results
├── DEPLOYMENT.md              Production deployment guide
└── postman/CargoTrace.postman_collection.json
resources/
├── css/app.css                Tailwind 4 theme + component layer
├── js/app.js                  Leaflet map, Chart.js charts, dropdowns, modals, weather, geocoding
└── views/                     layouts, auth, dashboard, shipments, carriers, locations,
                               users, exceptions, notifications, audit
routes/
├── web.php                    Blade UI routes (role groups)
└── api.php                    Sanctum REST API
tests/Feature/                 Auth, shipment, tracking, ETA, exception, API tests
```

## REST API

Base URL: `/api`. Public: `POST /register`, `POST /login`. Everything else needs
`Authorization: Bearer <token>`.

```
POST   /api/register                         Register a customer account
POST   /api/login                            Issue a Sanctum token
POST   /api/logout                           Revoke the current token
GET    /api/user                             Current user + unread notifications

GET    /api/shipments                        Paginated, searchable, filterable list
POST   /api/shipments                        Create (staff only)
GET    /api/shipments/{id}                   Detail with relations
PUT|PATCH /api/shipments/{id}                Update (staff; customers cannot)
DELETE /api/shipments/{id}                   Archive / soft delete (admin)

GET    /api/shipments/{id}/tracking          Append-only history
POST   /api/shipments/{id}/tracking          Append an event (validated transitions)

GET    /api/shipments/{id}/exceptions        Exceptions for a shipment
POST   /api/shipments/{id}/exceptions        Report an exception (staff)
PATCH  /api/exceptions/{id}                  Update exception status/severity

GET    /api/carriers                         List carriers (staff)
POST   /api/carriers                         Create (admin)
GET    /api/carriers/{id}                    Detail

GET    /api/locations                        List locations (staff)
POST   /api/locations                        Create (admin)
GET    /api/locations/{id}                   Detail
```

Error responses always use the same envelope:

```json
{ "message": "The given data was invalid.", "errors": { "field": ["…"] } }
```

401 `{"message":"Unauthenticated."}`, 403 `{"message":"…"}`, 404 `{"message":"Resource not found."}`.

See [docs/API.md](docs/API.md) for every parameter and example, and import
`docs/postman/CargoTrace.postman_collection.json` into Postman (or run it with Newman).

## Tests

```bash
php artisan test
```

The suite runs against the MySQL database named in `phpunit.xml` (`cargotrace_test`; create it
once with `CREATE DATABASE cargotrace_test`). Latest verified run: **44 tests, 177 assertions, all
passing** — covering login/logout, shipment CRUD and validation, customer isolation, tracking
append-only guarantees, invalid transitions, chronology, terminal delivery, ETA tiering, exception
transitions and API authorization/HTTP codes.

API smoke test through the shipped Postman collection:

```bash
npx newman run docs/postman/CargoTrace.postman_collection.json
```

Latest verified run: **32 requests, 64 assertions, 0 failures**.

More detail: [docs/TESTING.md](docs/TESTING.md).

## External services

| Service | Used for | Key required |
| ------- | -------- | ------------ |
| OpenStreetMap Nominatim | Geocoding locations (admin "Look up coordinates" button) | No |
| Open-Meteo | Current weather at the shipment's position on the detail page | No |
| OSM tiles | Map background | No |

Both services are wrapped with timeouts, caching and logging; when they fail the UI shows a clear
message and the rest of the application keeps working (`config/cargotrace.php`).

## Documentation index

- [docs/API.md](docs/API.md) — endpoint reference with examples
- [docs/DATABASE.md](docs/DATABASE.md) — ERD and data dictionary
- [docs/TESTING.md](docs/TESTING.md) — automated + manual test guide
- [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md) — deploying to a production server
- [docs/postman/](docs/postman/) — Postman collection

## Known limitations

- Weather is sampled at the latest known shipment coordinates; there is no forecast history.
- Geocoding is best-effort (Nominatim usage policy). Coordinates can always be entered manually.
- Notifications are in-app only; no email or SMS channel is configured.
- The map draws a straight dashed line between waypoints, not real sea routes.
- Queues are not used; notifications and audit rows are written synchronously.

## Attribution

- [Laravel](https://laravel.com), [Tailwind CSS](https://tailwindcss.com), [Vite](https://vite.dev)
- [Leaflet](https://leafletjs.com) — BSD-2-Clause
- Map data © [OpenStreetMap contributors](https://www.openstreetmap.org/copyright), tiles by OSM
- Geocoding by [Nominatim](https://nominatim.org), data © OpenStreetMap contributors
- Weather by [Open-Meteo](https://open-meteo.com) (CC BY 4.0)
- Charts by [Chart.js](https://www.chartjs.org) (MIT)

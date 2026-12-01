# Testing guide & verified results

Everything below was executed on this project's final code. Results are copied from the actual
terminal output, not estimated.

## Test environment

| Component | Value |
| --------- | ----- |
| PHPUnit | 11.x (Laravel 12 default) |
| Database | MySQL/MariaDB `cargotrace_test` (see `phpunit.xml`) |
| Isolation | `RefreshDatabase` — the schema is migrated once and wrapped in transactions |
| Server required? | No, feature tests run in-process |

Create the test database once:

```sql
CREATE DATABASE cargotrace_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Run the suite:

```bash
php artisan test
```

## Verified run

```text
Tests:    44 passed (177 assertions)
Duration: 5.35s
```

| File | Tests | What is covered |
| ---- | ----: | --------------- |
| `tests/Feature/AuthTest.php` | 7 | Login page renders; valid login redirects to dashboard, sets `last_login_at`; wrong password keeps the guest; inactive accounts are rejected; API login returns a Sanctum token that authenticates and can be revoked; API bad credentials return 401 with the standard message; API registration forces the `customer` role |
| `tests/Feature/ShipmentTest.php` | 7 | Operator creates a shipment in `CREATED` with generated `SHP-YYYYMM-####` number, items, initial tracking event, notification and audit entry; at least one item required; `expected_arrival` must follow departure; `status`/`current_status` are not mass-assignable; customers get 403; customers only see their own shipments; only admins can archive (soft delete) |
| `tests/Feature/TrackingTest.php` | 8 | Valid append; `CREATED → IN_TRANSIT` rejected with the exact allowed-next message; event time can never go backwards; same-timestamp status change rejected; `DELIVERED` is terminal; waypoint events update the shipment position without changing status; customers blocked; API history is chronological and includes meta |
| `tests/Feature/EtaServiceTest.php` | 7 | Deterministic clock (`Carbon::setTestNow`); ON_TIME within tolerance; LOW ≤ 6 h; MEDIUM ≤ 24 h vs HIGH > 24 h with/without the 12 h tolerance flag; `actual_arrival` wins over estimate; undelivered shipments without ETA are measured against now; DELIVERED without any arrival reference is UNKNOWN; `delayed()`/`onTime()` scopes |
| `tests/Feature/ExceptionTest.php` | 6 | Opening an exception (OPEN/HIGH) with notification + audit; OPEN → INVESTIGATING → RESOLVED with notes; resolution without notes returns 422; RESOLVED is terminal; customers blocked; API open + resolve flow |
| `tests/Feature/ShipmentApiTest.php` | 8 | 401 without token; paginated list with filters; customer isolation via `meta.total`; foreign shipment 403; create/update/archive through the API (201, messages, soft delete); 422 validation envelope; customer create 403; tracking POST + invalid transition 422 |
| `tests/Feature/ExampleTest.php` | 1 | Guests hitting `/` are redirected to `/login` |

## Postman / Newman

The collection in `docs/postman/CargoTrace.postman_collection.json` drives the real HTTP API. Start
the app first:

```bash
php artisan serve
npx newman run docs/postman/CargoTrace.postman_collection.json
```

Verified run against `http://127.0.0.1:8000/api`:

```text
requests      32      0 failed
assertions    64      0 failed
total run     16 s    average response 329 ms
```

The collection covers authentication (login, wrong password, current user), shipments (list,
401, 422, create, 403 for customers, show, patch), tracking (history, invalid transition, the full
CREATED → BOOKED → PICKED_UP → IN_TRANSIT → DELIVERED chain, 422 after delivery), exceptions
(open, list, investigate, resolve-without-notes 422, resolve), carriers, locations and cleanup
(archive the demo shipment, logout).

> The login route is rate limited (`throttle:5,1`). Running the collection several times within a
> minute can legitimately return **429**; wait a moment and re-run. This is the intended protection,
> not a bug.

## Manual verification (browser + curl)

Performed on the running app with the seeded database:

- **Admin session** — dashboard KPIs and charts load; shipments index filters/sorts/paginates;
  shipment detail renders the Leaflet map (origin, destination, current position, event polylines),
  the chronological timeline, the ETA/delay panel and live weather from Open-Meteo; create and edit
  forms populate carriers/locations; tracking and exception forms submit successfully; the status
  select only offers allowed next transitions.
- **Console** — zero JavaScript errors/warnings recorded on the dashboard, shipment list/detail,
  create page, exceptions, carriers, locations, notifications, audit log and users pages.
- **Conditional UI** — a customer account sees only its own shipments and no admin menu entries.
- **Server-side rules probed with curl** — unauthenticated API → 401; customer creating a shipment
  → 403; missing shipment → 404; invalid payload → 422; backwards `event_time` → 422; same-second
  status change → 422; valid transition → 201. The UI date-time inputs were then switched to
  second precision (`step="1"`) so operators can record events in quick succession.

## Test data hygiene

Feature tests run in `cargotrace_test` and are rolled back. The Newman collection writes into the
development database; it cleans up the shipment it creates, but leaves the two demo carriers, two
locations and API-registered users behind. Run `php artisan migrate:fresh --seed` to return to the
pristine demo world.

# CargoTrace REST API

Base URL: `http://<host>/api`

All requests should send `Accept: application/json`. Authenticated endpoints require a Sanctum
bearer token obtained from `POST /api/login`.

```bash
curl -X POST http://127.0.0.1:8000/api/login \
  -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"email":"admin@cargotrace.test","password":"password","device_name":"docs"}'
```

```json
{
  "message": "Login successful.",
  "token": "12|f6F0…",
  "token_type": "Bearer",
  "user": { "id": 1, "name": "Ayu Kartika", "role": "admin", "...": "…" }
}
```

Send the token on every protected request:

```
Authorization: Bearer 12|f6F0…
```

## Error envelope

| Status | Body |
| ------ | ---- |
| 401 | `{"message":"Unauthenticated."}` |
| 403 | `{"message":"This action is unauthorized."}` (policy message when available) |
| 404 | `{"message":"Resource not found."}` |
| 422 | `{"message":"The given data was invalid.","errors":{"field":["…"]}}` |
| 429 | `{"message":"Too Many Attempts."}` — login is limited to 5/min, register 10/min |

Pagination envelope for list endpoints:

```json
{
  "data": [ … ],
  "links": { "first": "…", "last": "…", "prev": null, "next": "…" },
  "meta": { "current_page": 1, "per_page": 15, "total": 26, "…": "…" }
}
```

---

## Authentication

### `POST /register`

Public. Self-registration always creates a **customer**.

| Field | Rules |
| ----- | ----- |
| `name` | required, ≤120 |
| `email` | required, email, unique |
| `password` | required, confirmed, min 8, letters + numbers |
| `password_confirmation` | required |
| `company`, `phone` | optional |
| `device_name` | optional token label |

`201` with `{message, token, token_type, user}`.

### `POST /login`

| Field | Rules |
| ----- | ----- |
| `email` | required, email |
| `password` | required |
| `device_name` | optional |

`200` with token, or `401` with `"The provided credentials are incorrect."`.
Inactive accounts cannot log in.

### `POST /logout` *(auth)*

Deletes the current access token. Returns `{"message":"Logged out."}`.

### `GET /user` *(auth)*

```json
{
  "user": { "id": 4, "name": "Andi Wijaya", "role": "customer", "...": "…" },
  "unread_notifications": 3
}
```

---

## Shipments

### `GET /shipments` *(auth)*

Customers only receive their own shipments.

| Query | Values | Notes |
| ----- | ------ | ----- |
| `q` | text | shipment number, cargo type, customer name, carrier name |
| `status` | `CREATED`, `BOOKED`, `PICKED_UP`, `IN_TRANSIT`, `DELIVERED` | |
| `carrier_id` | integer | must exist |
| `delay` | `on_time`, `delayed` | effective arrival vs expected arrival |
| `from`, `to` | dates | filter on expected departure |
| `sort` | `shipment_number`, `current_status`, `expected_arrival`, `created_at` | default `created_at` |
| `direction` | `asc`, `desc` | default `desc` |
| `per_page` | 1–100 | default 15 |

```bash
curl "http://127.0.0.1:8000/api/shipments?status=IN_TRANSIT&per_page=5" \
  -H "Accept: application/json" -H "Authorization: Bearer $TOKEN"
```

### `POST /shipments` *(staff)*

| Field | Rules |
| ----- | ----- |
| `customer_id` | required, active customer |
| `carrier_id` | required, active carrier |
| `origin_location_id`, `destination_location_id` | required, must differ |
| `cargo_type` | `general`, `electronics`, `textile`, `machinery`, `perishable`, `hazardous`, `automotive`, `pharmaceutical` |
| `weight_kg` | required, 0.01–500000 |
| `volume_cbm` | optional, 0–10000 |
| `expected_departure` | required date |
| `expected_arrival` | required, after departure |
| `estimated_arrival` | optional, not before departure |
| `notes` | optional |
| `items` | required array (1–50); each: `description` (required), `quantity` (required ≥1), `weight_kg`, `declared_value_usd` |

`201` with `{message:"Shipment created.", data:{…}}`. The shipment starts in `CREATED` with a
generated `shipment_number` and an initial tracking event; the customer receives a notification.

### `GET /shipments/{id}` *(auth, policy)*

Includes customer, carrier, origin, destination, items, tracking events with their creators,
exceptions with reporter/resolver, and a computed `delay` block:

```json
"delay": { "is_delayed": true, "hours": 10.0, "tier": "MEDIUM", "tier_label": "Medium Delay" }
```

### `PUT|PATCH /shipments/{id}` *(staff)*

Same field rules as create, all `sometimes`; `status` is not accepted. Returns
`{message:"Shipment updated.", data:{…}}`.

### `DELETE /shipments/{id}` *(admin)*

Soft delete. Returns `{"message":"Shipment SHP-… archived."}`.

```json
{ "message": "Shipment SHP-202611-0008 archived." }
```

---

## Tracking

Events are append-only. There is no update or delete endpoint.

### `GET /shipments/{id}/tracking` *(auth, policy)*

Oldest first, plus meta:

```json
{
  "data": [ { "id": 12, "status": "BOOKED", "event_time": "2026-11-22T10:00:00+07:00", "…": "…" } ],
  "meta": { "shipment_number": "SHP-202611-0008", "current_status": "IN_TRANSIT", "events_count": 5 }
}
```

### `POST /shipments/{id}/tracking` *(staff)*

| Field | Rules |
| ----- | ----- |
| `status` | required, one of the five statuses |
| `event_time` | required, ≤ now, must not be before the latest event, and a status change must be strictly later |
| `location_id` | optional, existing location |
| `location_name` | required if `location_id` is empty |
| `latitude`, `longitude` | optional, required in pairs |
| `description` | optional |
| `estimated_arrival` | optional, not before `event_time` |

Business rules:

- Only `CREATED → BOOKED → PICKED_UP → IN_TRANSIT → DELIVERED` is allowed.
- `DELIVERED` is terminal; nothing can be appended afterwards.
- Sending the same status records a waypoint (no transition needed).
- Coordinates update the shipment's current position; `estimated_arrival` updates the ETA.

`201` with the created event, or `422` naming the allowed next status:

```json
{ "message": "The given data was invalid.",
  "errors": { "status": ["Invalid transition CREATED → IN_TRANSIT. Allowed next status: BOOKED."] } }
```

---

## Exceptions

### `GET /shipments/{id}/exceptions` *(auth, policy)*

Newest first with reporter and resolver.

### `POST /shipments/{id}/exceptions` *(staff)*

| Field | Rules |
| ----- | ----- |
| `type` | `CUSTOMS_HOLD`, `WEATHER_DELAY`, `PORT_CONGESTION`, `DAMAGED`, `MISROUTED`, `DOCUMENTATION_ISSUE` |
| `severity` | `LOW`, `MEDIUM`, `HIGH`, `CRITICAL` |
| `detected_at` | required, ≤ now |
| `description` | required |

`201` in `OPEN` state. Customer and staff are notified, and an audit row is written.

### `PATCH /exceptions/{id}` *(staff)*

| Field | Rules |
| ----- | ----- |
| `status` | required: `OPEN`, `INVESTIGATING`, `RESOLVED` |
| `severity` | optional |
| `resolution_notes` | required when resolving |

Transitions: `OPEN → INVESTIGATING|RESOLVED`, `INVESTIGATING → RESOLVED`, `RESOLVED` is terminal.
Resolving stamps `resolved_at` and `resolved_by`.

---

## Carriers

| Method | Path | Access | Notes |
| ------ | ---- | ------ | ----- |
| GET | `/carriers` | staff | `q`, `active=0|1`, `per_page`; includes `shipments_count` |
| POST | `/carriers` | admin | `name` unique, `code` unique (`[A-Za-z0-9_-]`), contacts optional, `is_active` |
| GET | `/carriers/{id}` | staff | single carrier with shipment count |

## Locations

| Method | Path | Access | Notes |
| ------ | ---- | ------ | ----- |
| GET | `/locations` | staff | `q`, `type` (`port`, `airport`, `warehouse`, `city`), `country_code`, `per_page` |
| POST | `/locations` | admin | `name`, `code` (unique), `type`, `city`, `country`, `country_code` (2 letters), optional `latitude`/`longitude` pair, `timezone` |
| GET | `/locations/{id}` | staff | single location |

Latitude/longitude are formatted to 7 decimals.

---

## Postman

Import `docs/postman/CargoTrace.postman_collection.json`. It contains 32 requests in seven
folders (Authentication, Shipments, Tracking, Exceptions, Carriers, Locations, Cleanup) with 64
assertions. Tokens and created IDs are stored automatically in collection variables, so a full
run behaves like a real client. Run headless with:

```bash
npx newman run docs/postman/CargoTrace.postman_collection.json
```

Login is throttled to 5 requests per minute; wait a minute between repeated full runs.

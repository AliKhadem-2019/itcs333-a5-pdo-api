# ITCS333 — Assignment 5: PDO + MySQL CRUD API (2.5%)

Build a JSON CRUD API for a `products` table using **PDO with prepared statements**. Correct HTTP methods, status codes, and input validation are required.

## Learning outcomes
CILO 4 — PDO, prepared statements, CRUD, JSON APIs, SQL-injection prevention.

## Layout
```
public/api/products.php   # your API endpoint (list/get/create/update/delete)
src/db.php                # PROVIDED: PDO connector (DB_DRIVER-aware)
schema.sql                # PROVIDED: table definition
seed.sql                  # PROVIDED: seed rows
```

## API contract
Base URL: `/api/products.php`

| Method | Query/body | Success | Error |
|---|---|---|---|
| GET | — | 200 JSON array of products | — |
| GET | `?id=N` | 200 JSON object | 404 `{"error":"not found"}` |
| POST | JSON `{name, price, stock}` | 201 `{"id":N,...}` | 422 `{"error":"validation","fields":{...}}` |
| PUT | `?id=N` + JSON body | 200 updated object | 404 / 422 |
| DELETE | `?id=N` | 200 `{"deleted":true}` | 404 |

- `name`: required, 1–100 chars · `price`: required, number ≥ 0 · `stock`: optional int ≥ 0 (default 0)
- All queries must use **prepared statements**.

## Rubric (100 points = 2.5%)
| # | Check | Points |
|---|---|---|
| 1 | `GET` returns 200 + JSON array of seeded rows | 15 |
| 2 | `GET ?id=` returns single row or 404 JSON | 15 |
| 3 | `POST` valid → 201 + new id | 20 |
| 4 | `POST` invalid → 422 + error JSON; nothing inserted | 10 |
| 5 | `PUT` updates row; 404 for missing id | 15 |
| 6 | `DELETE` removes row; 404 on repeat | 10 |
| 7 | SQL-injection probes cause no damage and no 500s | 15 |

## Database
The provided `src/db.php` uses **SQLite by default** (file `data/app.sqlite`, auto-created from `schema.sql`+`seed.sql`) so tests are deterministic everywhere. To use MySQL instead, set `DB_DRIVER=mysql` and the `DB_*` env vars (see `src/db.php`).

## How to work
Fork → enable Actions → clone → implement `public/api/products.php` → push → submit fork URL in Blackboard (Sunday 23:59, Week 11).

## Run the tests locally
```bash
composer install --working-dir=tests   # first time only
./run_tests.sh                          # resets a temp SQLite DB, starts php -S, runs HTTP tests
DB_DRIVER=mysql ./run_tests.sh          # optional: run against MySQL
```

## Rules
Individual assignment. Do not modify `tests/`, `.github/`, or `src/db.php`. Official grading uses the instructor's pristine test copy.


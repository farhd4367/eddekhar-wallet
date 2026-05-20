# Eddekhar Wallet Service

Production-grade **Employee Wallet & Payroll Integration** backend service.

## Stack

| Layer | Technology |
|---|---|
| Framework | Laravel 13 |
| Language | PHP 8.3 |
| Database | MySQL 8.0 |
| Cache / Queue | Redis 7 |
| Containerization | Docker + Nginx |
| API Docs | Swagger / OpenAPI (L5-Swagger) |

---

## Architecture

The codebase follows **Clean Architecture** with strict separation of concerns:

```
app/
├── DTOs/               # Immutable data transfer objects
├── Enums/              # PHP 8.1+ backed enums
├── Events/             # Domain events
├── Exceptions/         # Domain-specific exceptions
├── Http/
│   ├── Controllers/Api/V1/   # Thin controllers — delegate to services
│   ├── Requests/Api/V1/      # Form request validation
│   └── Resources/Api/V1/     # API response transformation
├── Jobs/               # Queued background jobs
├── Listeners/          # Event listeners
├── Models/             # Eloquent models with typed casts
├── Providers/          # DI bindings
├── Repositories/
│   ├── Contracts/      # Interfaces
│   └── Eloquent/       # Implementations
├── Services/           # Business logic
└── Support/            # Shared utilities (MoneyMath, etc.)
```

### Key design decisions

- **Repository Pattern**: All DB access abstracted behind interfaces, injected via IoC
- **Service Layer**: Controllers never touch the DB — all logic lives in services
- **DTOs**: All cross-layer data transfer uses typed readonly DTOs
- **Idempotency**: Transfers and withdrawals accept an `idempotency_key` — duplicate requests return the cached result safely
- **Ledger immutability**: Every balance change creates an immutable `wallet_transactions` record with `balance_before` and `balance_after`
- **Concurrency safety**: All balance mutations use `DB::transaction()` + `lockForUpdate()` to prevent race conditions and double spending
- **Reserved balance**: Withdrawal funds are immediately reserved (`reserved_balance`) so they cannot be double-spent while the bank processes the payment
- **Queue workers**: Payroll events and bank submissions are processed asynchronously — failures are retried with configurable backoff

---

## Database Schema

```
employees               — UUID, employee_code, status, base_salary, currency
wallets                 — UUID, employee_id, type (salary|savings), balance, reserved_balance
wallet_transactions     — Immutable ledger: reference_id, type, amount, balance_before, balance_after
transfer_records        — atomic transfers with from/to wallet links
payroll_events          — idempotent payroll webhooks with status tracking
bank_withdrawals        — withdrawal lifecycle: pending → reserved → submitted → completed/failed
idempotency_keys        — request deduplication with TTL
```

---

## Financial Safety Guarantees

| Concern | Implementation |
|---|---|
| Race conditions | `SELECT FOR UPDATE` on all balance reads |
| Double spending | Reserved balance pattern for withdrawals |
| Idempotency | Idempotency key table + cached response |
| Audit trail | Immutable ledger with before/after balances |
| Atomic transfers | Both legs in a single DB transaction |
| Decimal precision | `decimal(20,2)` on all monetary columns |

---

## Getting Started

### With Docker (recommended)

```bash
cp .env.example .env
docker-compose up -d
docker-compose exec app php artisan key:generate
docker-compose exec app php artisan migrate
docker-compose exec app php artisan db:seed
```

The API will be available at `http://localhost:8000`.

### Local Development

```bash
composer install
cp .env.example .env
# Update DB_* and REDIS_* in .env
php artisan key:generate
php artisan migrate
php artisan db:seed
php artisan serve &
php artisan queue:work redis --queue=payroll,bank-integration,default
```

---

## API Reference

### Base URL
```
http://localhost:8000/api/v1
```

### Endpoints

| Method | Path | Description |
|---|---|---|
| GET | `/health` | Service health check |
| GET | `/employees` | List employees (paginated, filtered) |
| POST | `/employees` | Create employee + provision salary wallet |
| GET | `/employees/{id}` | Get employee with wallets |
| PATCH | `/employees/{id}/status` | Update employee status |
| GET | `/employees/{id}/wallets` | List employee wallets |
| POST | `/employees/{id}/wallets` | Create additional wallet |
| GET | `/wallets/{id}` | Get wallet + available balance |
| GET | `/wallets/{id}/transactions` | Paginated ledger history |
| POST | `/transfers` | Transfer between wallets (idempotent) |
| POST | `/wallets/{id}/withdrawals` | Initiate bank withdrawal |
| GET | `/withdrawals/{id}` | Get withdrawal status |
| POST | `/bank/callback` | Receive async bank confirmation |
| POST | `/payroll/webhook` | Ingest payroll provider event |

### Swagger UI

Navigate to `http://localhost:8000/api/documentation` for the full interactive Swagger UI.

---

## Payroll Webhook Events

| Event Type | Description |
|---|---|
| `employee_onboarding` | Creates new employee + provisions wallet |
| `employee_status_update` | Updates employee status |
| `salary_run` | Credits salary wallet — skipped for inactive employees |

All events are idempotent — duplicate `event_id` values are safely ignored.

---

## Bank Withdrawal Flow

```
POST /wallets/{id}/withdrawals
    → Funds reserved (reserved_balance += amount)
    → Job queued: SubmitWithdrawalToBank

SubmitWithdrawalToBank (async)
    → Simulates bank API call
    → Stores bank_reference

POST /bank/callback  (from bank provider)
    → Success: balance debited, reservation released
    → Failure: reservation released, funds returned to spendable
```

---

## Running Tests

```bash
php artisan test
```

Test coverage includes:
- Employee CRUD API
- Wallet creation and duplicate prevention
- Transfer with insufficient balance
- Transfer idempotency
- Transfer currency mismatch
- Payroll deposit
- Payroll duplicate event (idempotency)
- Payroll skip for inactive employee
- Withdrawal reservation
- Successful bank callback
- Failed bank callback (fund release)
- Duplicate callback (idempotency)
- Transaction history pagination and filtering
- Health check

---

## Queue Workers

```bash
# Payroll events
php artisan queue:work redis --queue=payroll --tries=3

# Bank integration
php artisan queue:work redis --queue=bank-integration --tries=3

# Default / cleanup
php artisan queue:work redis --queue=default
```

Idempotency key cleanup runs daily via the scheduler:
```bash
php artisan schedule:work
```

---

## Postman Collection

Import `postman/eddekhar-wallet-service.postman_collection.json` into Postman. Set the `base_url` collection variable to your server URL.

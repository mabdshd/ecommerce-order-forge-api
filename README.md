# OrderForge API

[![CI](https://github.com/mabdshd/orderforge-api/actions/workflows/ci.yml/badge.svg)](https://github.com/mabdshd/orderforge-api/actions/workflows/ci.yml)
![PHP](https://img.shields.io/badge/PHP-8.3%2B-777BB4)
![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20)
![License](https://img.shields.io/badge/license-MIT-blue)

A production-style Laravel API that demonstrates reliable order, inventory, payment, webhook, and asynchronous workflows.

OrderForge is intentionally narrower than a complete e-commerce platform. Its purpose is to make difficult backend concerns inspectable: duplicate requests, concurrent inventory reservations, payment event replay, state transitions, transactional event publishing, queue retries, and operational visibility.

## Reliability guarantees demonstrated

- Repeating an order request with the same idempotency key does not create another order.
- Reusing an idempotency key with a different payload is rejected.
- Inventory rows are locked while reservations are created.
- Signed payment webhooks are verified before processing.
- Provider event identifiers are stored under a unique database constraint.
- Duplicate payment events do not apply inventory or order transitions twice.
- Order and payment states move through explicit allowed transitions.
- Domain events are stored in a transactional outbox alongside business changes.
- Asynchronous consumers are retryable and designed for at-least-once delivery.
- Every API response includes an `X-Request-Id` for log correlation.

## Architecture

```mermaid
flowchart LR
    Client --> API[Laravel API]
    API --> Auth[Sanctum]
    API --> Orders[Order actions]
    Orders --> MySQL[(MySQL)]
    Orders --> Locks[Redis idempotency lock]
    API --> Payments[Payment boundary]
    Payments --> Webhook[Signed webhook processor]
    Webhook --> MySQL
    MySQL --> Outbox[Transactional outbox]
    Outbox --> Redis[(Redis queues)]
    Redis --> Horizon[Horizon workers]
    Horizon --> Notify[Notifications and consumers]
```

See [docs/architecture.md](docs/architecture.md) for the detailed request and payment sequences, [docs/deployment.md](docs/deployment.md) for the reference release process, and [docs/github-setup.md](docs/github-setup.md) for publishing the repository professionally.

## Stack

- PHP 8.3+
- Laravel 13
- MySQL 8.4
- Redis 7.4
- Laravel Sanctum
- Laravel Horizon
- PHPUnit
- Larastan / PHPStan
- Laravel Pint
- Docker Compose
- OpenAPI
- k6

## Quick start

Requirements: Docker Engine with Docker Compose.

```bash
cp .env.example .env
make setup

# Commit the generated composer.lock before pushing the repository.
```

The API becomes available at:

```text
http://localhost:8080
```

Useful local endpoints:

```text
GET  /up
GET  /api/v1/products
GET  /horizon
GET  /docs/
GET  /openapi.yaml
```

Run the complete seeded checkout demo:

```bash
make demo
```

Demo accounts:

```text
customer@orderforge.test / CustomerPassword123!
admin@orderforge.test    / AdminPassword123!
```

These credentials are local seed data only and must never be deployed unchanged.

## Manual demo

### 1. Create a token

```bash
curl -s http://localhost:8080/api/v1/auth/token \
  -H 'Content-Type: application/json' \
  -d '{
    "email": "customer@orderforge.test",
    "password": "CustomerPassword123!",
    "device_name": "curl"
  }'
```

### 2. Create an order

```bash
curl -i http://localhost:8080/api/v1/orders \
  -H 'Authorization: Bearer YOUR_TOKEN' \
  -H 'Idempotency-Key: checkout-demo-001' \
  -H 'Content-Type: application/json' \
  -d '{"items":[{"product_id":1,"quantity":2}]}'
```

Repeat the exact request. The API returns the original order and includes:

```text
Idempotency-Replayed: true
```

Reuse the same key with a different quantity. The API returns `409 IDEMPOTENCY_KEY_REUSED`.

### 3. Start payment

```bash
curl -s -X POST http://localhost:8080/api/v1/orders/ORDER_ID/payments \
  -H 'Authorization: Bearer YOUR_TOKEN'
```

### 4. Simulate provider success

```bash
curl -s -X POST http://localhost:8080/api/v1/payment-simulator/PAYMENT_ID/succeed \
  -H 'Authorization: Bearer YOUR_TOKEN'
```

The simulator exists only in `local` and `testing` environments. It produces an HMAC-signed event and sends it through the same application service used by the public webhook endpoint.

## Commands

```bash
make lock        # Generate composer.lock on first setup
make up          # Start services
make down        # Stop services
make logs        # Follow logs
make shell       # Open an app shell
make migrate     # Run migrations
make fresh       # Rebuild and seed the database
make test        # Run tests
make quality     # Pint, PHPStan, and tests
make demo        # Run the checkout demo
make build-prod  # Build the production image
```

## Dependency lock

The source archive intentionally does not contain a fabricated `composer.lock`. The first `make setup` resolves dependencies inside the Docker environment and writes the real lock file to the repository. Review and commit that file before pushing; CI and production image builds deliberately fail when it is missing.

## Test and quality strategy

```bash
composer quality
```

The quality command runs:

1. Laravel Pint in check mode
2. Larastan / PHPStan
3. PHPUnit feature and unit tests

GitHub Actions also validates Composer metadata, runs a dependency security audit, migrates a MySQL test database, and lints the OpenAPI document.

## Concurrency demonstration

Seed a product with limited stock, obtain a token, then run:

```bash
k6 run \
  -e TOKEN='YOUR_TOKEN' \
  -e PRODUCT_ID=1 \
  -e VUS=20 \
  scripts/k6/checkout.js
```

Afterward, verify that confirmed plus active reservations never exceed available stock. Publish performance numbers only with the machine, container limits, database state, and exact command documented.

## API documentation

Interactive API documentation is served at `/docs/`. The source OpenAPI document is available at [public/openapi.yaml](public/openapi.yaml).

The main routes are:

```text
POST   /api/v1/auth/register
POST   /api/v1/auth/token
DELETE /api/v1/auth/token
GET    /api/v1/products
GET    /api/v1/products/{product}
GET    /api/v1/orders
POST   /api/v1/orders
GET    /api/v1/orders/{order}
POST   /api/v1/orders/{order}/payments
POST   /api/v1/orders/{order}/cancel
POST   /api/v1/webhooks/payments
```

## Failure model

Errors use a stable envelope:

```json
{
  "error": {
    "code": "INSUFFICIENT_INVENTORY",
    "message": "One or more products are no longer available in the requested quantity.",
    "details": {
      "product_id": 1,
      "requested": 2,
      "available": 1
    },
    "request_id": "01J..."
  }
}
```

## Transactional outbox semantics

OrderForge uses at-least-once publishing. The database change and outbox row commit together. A scheduled dispatcher submits unpublished rows to a Redis queue. Consumers must remain idempotent because a worker can fail after dispatching downstream work but before marking the outbox row as published.

This project does not claim exactly-once delivery across MySQL and Redis.

## Production deployment checklist

Before deploying:

- Generate a unique `APP_KEY`.
- Replace all seeded credentials.
- Use a long random payment webhook secret.
- Set `APP_ENV=production` and `APP_DEBUG=false`.
- Use managed or backed-up MySQL and Redis services.
- Require TLS at the load balancer or reverse proxy.
- Restrict Horizon access.
- Configure centralized logs, exception monitoring, uptime checks, and alerts.
- Run migrations as an explicit release step.
- Keep one scheduler process and the required Horizon worker capacity running.
- Set resource limits and health checks.
- Test database restore procedures.
- Review CORS origins and token expiration for the actual client.

Laravel source code alone cannot make an installation production-ready; the deployment environment and operating procedures are part of the system.

## Design decisions

Architecture decision records are in [docs/decisions](docs/decisions):

- Integer minor units for money
- Idempotency keys for order creation
- Row locking for inventory reservations
- Signed, deduplicated webhooks
- Transactional outbox with at-least-once consumers

## Non-goals

The initial release intentionally excludes a storefront, admin dashboard, coupons, tax calculation, shipping, refunds, multi-tenancy, event sourcing, and microservices.

## Security

Please read [SECURITY.md](SECURITY.md). Do not open a public issue for a suspected vulnerability. The generated archive also includes [VALIDATION.md](VALIDATION.md), which separates completed static validation from runtime checks that must be performed after dependency installation.

## License

MIT. See [LICENSE](LICENSE).

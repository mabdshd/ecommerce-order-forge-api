# Deployment guide

This repository includes a reference container deployment. It is suitable for demonstrating the release shape, but a real production installation still needs a chosen platform, TLS termination, managed secrets, backups, monitoring, and capacity planning.

## Build and publish

A semantic-version tag triggers `.github/workflows/release.yml`. The workflow:

1. Requires a committed `composer.lock`.
2. Builds the `production` Docker target.
3. Publishes immutable version tags and `latest` to GitHub Container Registry.
4. Emits provenance and an SBOM.

Example:

```bash
git tag v0.1.0
git push origin v0.1.0
```

## Configure

Create `.env.production` from `.env.production.example`. Use a secret manager where the platform supports one; do not commit this file.

Generate the application key with a disposable container:

```bash
docker run --rm ghcr.io/mabdshd/orderforge-api:0.1.0 php artisan key:generate --show
```

Generate independent random values for:

- `DB_PASSWORD`
- `MYSQL_ROOT_PASSWORD`
- `REDIS_PASSWORD`
- `PAYMENT_WEBHOOK_SECRET`

## Start the reference stack

```bash
docker compose \
  --env-file .env.production \
  -f compose.production.yaml \
  up -d
```

The release service completes migrations before the API, Horizon, and scheduler services start. Each long-running application container builds its own environment-specific Laravel optimization cache during startup.

Terminate TLS at a trusted reverse proxy or load balancer. Do not expose MySQL or Redis publicly.

## Required processes

Exactly one scheduler process should run for this deployment shape. Horizon can be scaled separately based on queue latency and throughput. API containers are stateless when sessions use the database and files are not used for durable storage.

## Health and readiness

- Container-level PHP-FPM health checks verify that the process accepts connections.
- Nginx checks Laravel's `/up` endpoint.
- External uptime monitoring should call `/up` through the public TLS endpoint.
- A deeper private readiness check may additionally test database and Redis connectivity, but it should be protected and should not leak infrastructure details.

## Database migrations

Prefer backward-compatible expand-and-contract migrations:

1. Add new nullable columns, tables, or indexes.
2. Deploy code that supports both old and new shapes.
3. Backfill data asynchronously when required.
4. Switch reads and writes to the new shape.
5. Remove old columns in a later release.

Avoid destructive schema changes in the same release that introduces the replacement code.

## Rollback

Application rollback:

```bash
ORDERFORGE_IMAGE=ghcr.io/mabdshd/orderforge-api:PREVIOUS_VERSION \
  docker compose \
  --env-file .env.production \
  -f compose.production.yaml \
  up -d app horizon scheduler
```

Do not automatically roll back database migrations unless the migration was explicitly designed and tested as reversible. Restore from a verified backup when a destructive data change cannot be safely reversed.

## Backups

At minimum:

- Automated MySQL backups with encrypted off-site retention
- Point-in-time recovery when supported
- A documented restore command
- Scheduled restore tests into an isolated environment
- Redis treated as disposable for cache and queues unless operational requirements demand persistence guarantees beyond the included AOF setting

## Observability

Connect production deployments to:

- Centralized structured logs
- Exception tracking
- Uptime monitoring
- Queue-latency and failed-job alerts
- Database saturation and slow-query monitoring
- Redis memory and eviction monitoring
- Container CPU, memory, restart, and disk alerts

Request IDs are returned in `X-Request-Id` and included in the log context.

## Security review before launch

- Confirm `APP_DEBUG=false`.
- Confirm the fake payment simulator routes return 404 in production.
- Rotate all demo credentials and secrets.
- Restrict Horizon access.
- Set exact CORS origins.
- Decide token expiration and revocation policy.
- Apply image and dependency vulnerability scanning.
- Run `composer audit` and the full CI suite.
- Verify rate limits against expected client and webhook traffic.
- Review proxy trust and real client IP configuration for the chosen platform.

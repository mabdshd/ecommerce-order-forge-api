# Validation status

## Completed in the artifact environment

- PHP syntax lint across every PHP source file
- JSON parsing for Composer and formatter configuration
- YAML parsing for Docker Compose, GitHub Actions, Dependabot, and OpenAPI
- Manual review of transaction boundaries, lock ordering, route-cache compatibility, production environment handling, and Docker service startup order

## Must be completed after generating `composer.lock`

The artifact environment did not have Composer package-network access, so dependency installation and framework execution could not be performed here. Before declaring a release production-ready, run:

```bash
make setup
make quality
make demo
make build-prod
```

Then push to GitHub and require a green CI run. The CI workflow performs dependency validation and audit, MySQL migrations, formatting checks, Larastan analysis, PHPUnit tests, and OpenAPI linting.

## Release acceptance checklist

- [ ] `composer.lock` is committed
- [ ] CI is green on the release commit
- [ ] Production Docker image builds from the lock file
- [ ] Seeded demo completes successfully
- [ ] Duplicate order request is replayed
- [ ] Changed payload with the same idempotency key is rejected
- [ ] Duplicate webhook does not apply inventory twice
- [ ] Reused webhook event ID with another payload is rejected
- [ ] Failed payment releases inventory
- [ ] Reservation expiration releases unpaid inventory
- [ ] Production simulator routes return 404
- [ ] `/up` passes through the deployed reverse proxy
- [ ] Database backup and restore have been tested
- [ ] Logs, exceptions, queue failures, and uptime are monitored
- [ ] Secrets and demo credentials have been replaced

# GitHub repository setup

## Repository metadata

**Name**

```text
orderforge-api
```

**Description**

```text
Production-style Laravel order and payment orchestration with idempotency, inventory locking, signed webhooks, Redis queues, and a transactional outbox.
```

**Suggested topics**

```text
laravel php rest-api mysql redis horizon payments webhooks idempotency queues transactional-outbox docker openapi phpunit
```

Add the deployed API documentation URL to the repository website field after a public demo is available.

## Default branch settings

Use `main` as the default branch. Enable:

- Require a pull request before merging
- Require the `quality` CI job to pass
- Require branches to be up to date before merging
- Require conversation resolution
- Block force pushes and branch deletion
- Squash merging
- Automatically delete merged branches

For a personal portfolio repository, one approving reviewer is optional. Do not configure a rule that prevents you from maintaining the repository when no second maintainer exists.

## Security settings

Enable:

- Dependabot alerts
- Dependabot security updates
- Secret scanning and push protection when available
- Private vulnerability reporting
- GitHub Actions restricted to required actions where practical

Keep workflow permissions read-only by default. The release workflow receives only `contents: read` and `packages: write`.

## First publication sequence

1. Run `make setup` so the real `composer.lock` is generated.
2. Run `make quality`, `make demo`, and `make build-prod`.
3. Commit the source and lock file.
4. Push to a private repository first.
5. Confirm CI is green.
6. Review the repository for secrets, proprietary names, and copied customer data.
7. Make the repository public.
8. Create a `v0.1.0` release.
9. Add architecture, API documentation, Horizon, and CI screenshots to the portfolio case study.

## Suggested release title

```text
OrderForge v0.1.0 — reliable checkout and payment workflow
```

The release notes should list demonstrated guarantees, known non-goals, setup instructions, and the exact test command used. Do not publish performance numbers until the environment and command are reproducible.

## Portfolio proof checklist

Before featuring the project prominently, the repository should visibly show:

- Green CI
- Committed dependency lock
- Tagged release
- Architecture diagram
- Interactive API documentation
- Meaningful feature tests
- Documented trade-offs
- Docker quick start
- No open setup defects
- No placeholder secrets or copied production data

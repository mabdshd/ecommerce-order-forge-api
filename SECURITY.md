# Security policy

## Reporting

Report suspected vulnerabilities privately to `abdullahbinshahid287@gmail.com`. Do not open a public issue containing exploit details or credentials.

Include the affected route or component, reproduction steps, potential impact, and a safe proof of concept when possible.

## Supported versions

Only the latest tagged release receives security fixes.

## Operational assumptions

- TLS is terminated by a trusted reverse proxy or load balancer.
- `APP_DEBUG` is disabled in production.
- Secrets are supplied through a protected environment or secret manager.
- MySQL and Redis are not publicly exposed.
- Horizon is access-controlled.
- Seeded demo credentials are never used in production.
- Backups are encrypted and restoration is tested.

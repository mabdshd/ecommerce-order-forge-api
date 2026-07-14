# ADR 0002: Require idempotency keys for order creation

## Context

Clients retry requests after timeouts and uncertain network failures. A retry must not create another order.

## Decision

`POST /orders` requires an `Idempotency-Key`. A normalized request fingerprint, resulting order, and response metadata are stored per user. A Redis lock coordinates concurrent requests; a database unique constraint is the durable boundary.

## Consequences

Equivalent retries return the original order. Reusing a key with a different payload returns a conflict. Records expire and are pruned after the configured retention period.

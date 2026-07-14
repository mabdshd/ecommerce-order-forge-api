# ADR 0005: Use a transactional outbox

## Context

Writing an order to MySQL and immediately publishing to Redis can leave the systems inconsistent if either operation fails.

## Decision

The domain change and an outbox message commit in the same MySQL transaction. A scheduled process queues unpublished rows for Horizon workers.

## Consequences

Committed changes retain a durable event to publish later. Delivery is at least once; a worker may dispatch downstream work and fail before marking the row published. Consumers therefore need idempotency.

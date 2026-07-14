# Architecture

## Order creation

```mermaid
sequenceDiagram
    participant C as Client
    participant A as Laravel API
    participant R as Redis lock
    participant D as MySQL
    participant O as Outbox

    C->>A: POST /orders + Idempotency-Key
    A->>R: Acquire distributed lock
    A->>D: Look up idempotency record
    alt completed request
        D-->>A: Existing order
        A-->>C: Original response + replay header
    else new request
        A->>D: Begin transaction
        A->>D: Lock inventory rows
        A->>D: Validate stock and prices
        A->>D: Create order, lines, reservations
        A->>D: Increase reserved quantities
        A->>O: Insert order.created message
        A->>D: Store idempotent response
        A->>D: Commit
        A-->>C: 201 Created
    end
    A->>R: Release lock
```

The Redis lock reduces duplicate work across application instances. The database unique constraint on `(user_id, key)` remains the durable safety boundary.

## Payment webhook

```mermaid
sequenceDiagram
    participant P as Payment provider
    participant W as Webhook controller
    participant D as MySQL
    participant O as Outbox
    participant Q as Redis/Horizon

    P->>W: Signed payment event
    W->>W: Verify HMAC and timestamp
    W->>D: Begin transaction
    W->>D: Insert provider event ID
    alt duplicate event
        D-->>W: Unique event already exists
        W-->>P: 200 duplicate=true
    else new event
        W->>D: Lock payment and inventory
        W->>D: Apply explicit state transition
        W->>D: Commit/release reservations
        W->>O: Insert domain message
        W->>D: Commit
        W-->>P: 200 accepted
    end
    O->>Q: Scheduled publisher dispatches message
    Q->>Q: Retryable, idempotent consumer
```

## Module boundaries

- `Actions`: application workflows and transaction boundaries.
- `Domain`: enums and explicit state rules.
- `Models`: persistence and relationships.
- `Infrastructure`: replaceable external-service implementations.
- `Support`: focused technical components such as signing and fingerprints.
- `Jobs`: asynchronous, retryable consumers.
- `Http`: transport validation, authorization, and resources.

The project does not add repository interfaces around ordinary Eloquent operations. The payment provider has an interface because it is a genuine external dependency with a local fake and a future real adapter.

## Consistency model

- MySQL transactions provide atomic changes within the commerce database.
- Inventory reservation uses pessimistic row locks.
- Redis locks coordinate duplicate requests across instances.
- Webhook receipt uniqueness provides durable event deduplication.
- The outbox provides at-least-once event publishing, not distributed exactly-once delivery.
- Downstream consumers must be idempotent.

## Trust boundaries

- API tokens identify callers.
- Policies limit order access to the owner or an administrator.
- The payment webhook does not trust its JSON body until HMAC verification succeeds.
- Local simulator routes are unavailable outside local and testing environments.
- Operations routes require a token with the `operations` ability.

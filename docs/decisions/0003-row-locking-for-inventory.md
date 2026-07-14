# ADR 0003: Use row locking for inventory reservations

## Context

Two checkouts can observe the same available quantity and both reserve it unless availability is checked under concurrency control.

## Decision

The order transaction selects inventory rows using `FOR UPDATE`, then recalculates sellable quantity before reserving stock.

## Consequences

Competing writes serialize per inventory row. Requests involving many popular products can wait or deadlock, so product identifiers are normalized and transactions retry a bounded number of times.

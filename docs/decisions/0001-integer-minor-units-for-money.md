# ADR 0001: Store money in integer minor units

## Context

Binary floating-point values cannot represent many decimal currency values exactly.

## Decision

Prices and totals are stored as unsigned integers in the currency's minor unit. For USD, `12900` represents `$129.00`.

## Consequences

Arithmetic and equality checks are deterministic. Formatting is performed at the API or presentation boundary. Currency-specific decimal rules would require a dedicated money component before adding non-two-decimal currencies.

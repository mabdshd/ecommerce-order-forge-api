# ADR 0004: Sign and deduplicate payment webhooks

## Context

Webhook endpoints are public and providers may retry the same event.

## Decision

The raw body is signed with HMAC-SHA256 and a timestamp. The receiver verifies the signature and tolerance before parsing. Provider event identifiers are stored under a unique constraint.

## Consequences

Modified and stale payloads are rejected. Replayed event identifiers return success without applying state or inventory changes twice. Secret rotation would require accepting active and previous secrets during a controlled window.

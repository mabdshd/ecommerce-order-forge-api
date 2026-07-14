# Contributing

1. Create a focused branch from `main`.
2. Add or update tests for behavioral changes.
3. Run `composer quality`.
4. Update the OpenAPI document and decision records when contracts or architecture change.
5. Keep pull requests small enough to review.

## Local checks

```bash
vendor/bin/pint
vendor/bin/phpstan analyse --memory-limit=1G
php artisan test
```

Do not commit `.env`, real customer data, production credentials, or provider secrets.

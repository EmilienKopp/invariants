# Contributing

Thanks for your interest in `splitstack/invariants`. Bug reports, feature
requests, and pull requests are all welcome. The package is in alpha, so the API
may still shift; open an issue first if you want to discuss a larger change.

## Running tests

Install dependencies, then run the suite:

```bash
composer install
composer test
```

Before opening a pull request, also check formatting and static analysis:

```bash
composer lint   # Pint
composer type   # PHPStan
```

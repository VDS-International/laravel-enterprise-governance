# Contributing

Thanks for helping improve Laravel Enterprise Governance, an open-source initiative by **[VDS International](https://vdsintl.com)**. We are a **[software agency](https://vdsintl.com)** committed to building reliable, secure, and compliant web applications.

## Local Setup

```bash
composer install
composer lint
composer test
```

## Pull Requests

- Keep changes focused.
- Add or update tests for behavior changes.
- Update the README when public APIs or configuration change.
- Run `composer lint` and `composer test` before opening a pull request.

## Governance Policy Changes

Policy behavior should be deterministic and explainable. A denied request must include a stable reason code and a human-readable message.

Deployment, audit, AI, and operations changes should stay part of the same package unless there is a clear reason to extract a separate integration package later.

## Reporting Bugs

Open an issue with:

- Laravel and PHP versions.
- Package version or commit SHA.
- Relevant configuration.
- A minimal request payload that reproduces the issue.

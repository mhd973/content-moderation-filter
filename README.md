# Content Moderation Filter

A small Arabic-oriented PHP prototype that rejects posts containing configured phrases before the content is stored.

## Overview

The project demonstrates a two-layer moderation workflow. JavaScript gives immediate, advisory feedback while PHP performs the authoritative decision on submission. Administrators manage phrase rules through an authenticated session protected by CSRF tokens.

The application is intended as a learning and portfolio prototype. It is not a production semantic-moderation service and should not be used for consequential decisions without human review, an appeal process, and broader abuse testing.

## Features

Implemented:

- Server-side moderation before database insertion.
- Advisory browser warnings using the same normalization strategy.
- Unicode-aware boundaries for letters and numbers.
- Arabic diacritic and tatweel normalization.
- Prepared database statements.
- Authenticated administrator login using a configured password hash.
- CSRF protection for posting, administrator login, logout, and rule mutation.
- Generic client-facing failures with server-side diagnostic logging.
- Session expiry and secure cookie options.
- Synthetic schema and demonstration rules.
- Focused moderation and security-helper tests.

Partially implemented:

- Phrase matching handles literal normalized rules but not meaning, intent, Unicode confusables, or spelling variation.
- Basic session throttling slows repeated post submissions but is not distributed rate limiting.
- The client preview downloads the rule list; deployments needing confidential rules should disable the preview.

Planned improvements:

- Persistent login-attempt throttling.
- Audited rule-change history.
- A human-review and appeal workflow.
- Database-backed integration tests in a disposable environment.
- Metrics for false positives and bypass attempts without retaining private content.

## Technology stack

- PHP 8 or later.
- PDO with MySQL or MariaDB.
- JavaScript using Unicode property escapes.
- HTML and CSS with right-to-left Arabic presentation.

Recommended PHP extensions: `pdo_mysql`, `mbstring`, and `intl`. The code has limited fallbacks when `mbstring` or `intl` is unavailable, but both are recommended for Arabic text.

## Architecture

- `index.php` validates the post, obtains rules, performs the server-side moderation decision, and stores accepted content.
- `moderation.php` contains text normalization and phrase-boundary matching.
- `filter.js` mirrors the matching behavior for advisory browser feedback.
- `admin_login.php` establishes an administrator session using an environment-provided password hash.
- `admin_add_phrase.php` and `add_racist_phrase.php` provide protected HTML and JSON rule-mutation surfaces.
- `bootstrap.php` centralizes session, CSRF, security-header, authorization, JSON-response, and escaping helpers.
- `db_connect.php` creates an environment-configured PDO connection.

More detail is available in [docs/filtering-algorithm.md](docs/filtering-algorithm.md).

## Installation and setup

1. Install PHP 8+, MySQL or MariaDB, and Node.js only if you want to run the JavaScript syntax check.
2. Create a dedicated local database and least-privilege database user.
3. Import `database.sql` into that database. The file does not create or select a database automatically.
4. Copy the variable names from `.env.example` into your local process, web-server, or container environment. The application intentionally does not commit or automatically load a `.env` file.
5. Generate an administrator password hash locally:

   ```powershell
   php -r "echo password_hash('choose-a-local-password', PASSWORD_DEFAULT), PHP_EOL;"
   ```

6. Store the generated hash as `MODERATION_ADMIN_PASSWORD_HASH`. Never commit the password or generated hash in a local environment file.
7. For HTTPS, set `SESSION_COOKIE_SECURE=true`.
8. Configure the web root to serve this directory and open `index.php`.

## Configuration

| Variable | Purpose |
|---|---|
| `DB_HOST` | Database host; defaults to `127.0.0.1`. |
| `DB_PORT` | Database port; defaults to `3306`. |
| `DB_NAME` | Required database name. |
| `DB_USER` | Required least-privilege database user. |
| `DB_PASSWORD` | Required local database password. |
| `MODERATION_ADMIN_USERNAME` | Required administrator username. |
| `MODERATION_ADMIN_PASSWORD_HASH` | Required `password_hash` result. |
| `ADMIN_SESSION_TTL` | Administrator inactivity timeout in seconds; default `1800`. |
| `SESSION_COOKIE_SECURE` | Set to `true` when HTTPS is used. |

`.env` files are ignored. `.env.example` contains placeholders only.

## Database

`database.sql` creates `moderation_rules` and `posts`. Its two demonstration phrases are synthetic and are safe to replace with a locally reviewed rule set. Do not use real user posts, exported production records, or private moderation data in the repository.

## Testing

Run the checks documented in [docs/testing.md](docs/testing.md). Automated tests do not require a database. A separate synthetic MySQL database is still required for the manual integration checks.

## Project structure

- `bootstrap.php` — shared security and request helpers.
- `db_connect.php` — PDO factory using environment variables.
- `moderation.php` — normalization and phrase matching.
- `index.php` — public post workflow.
- `admin_*.php` — protected administrator workflow.
- `get_phrase.php` — browser-preview rule endpoint.
- `filter.js` and `styles.css` — browser behavior and presentation.
- `tests/` — dependency-free CLI checks.
- `docs/` — algorithm and testing notes.

## Security and privacy

Rule mutations require both an active administrator session and a valid CSRF token. Password verification uses PHP's adaptive `password_hash`/`password_verify` APIs. Database statements are prepared, failures shown to clients are generic, and rendered messages are escaped.

This prototype stores accepted post content. A real deployment must define retention, deletion, access control, moderation appeals, logging minimization, and breach-response policies. Do not use real personal data in demonstrations.

## Project status

Status: Functional prototype

Audited completion: 66% as of 2026-07-21

The core local workflow and safety controls are implemented and receive focused CLI checks. Database integration, browser testing, distributed rate limiting, and production operational controls still require manual verification.

## Known limitations

- Literal phrase rules cannot understand context or intent.
- Confusable characters and novel obfuscation can bypass matching.
- Phrase-list disclosure is necessary for the optional client preview.
- There is no administrator account database, audit trail, or recovery flow.
- No live browser or MySQL integration test is included.

## Future improvements

- Replace phrase-list download with a server-only preview endpoint when confidentiality is required.
- Add a disposable database integration suite.
- Add accessible browser tests for right-to-left presentation.
- Add rule lifecycle, audit, and appeal features.
- Measure false positives using synthetic datasets.

## Author and contributions

The available source does not establish a complete contributor record. Preserve accurate contributor history when repository metadata becomes available and avoid claiming sole authorship without evidence.

## License

No license has been selected yet.
## Problem Solved

This prototype rejects configured harmful phrases in submitted content before persistence or display.

## Intended Users

Developers evaluating server-side text moderation and administrators maintaining a controlled synthetic rule set.

## Implemented Features

- Server-side phrase filtering with prepared database access.
- Authenticated rule-management and CSRF-protected mutations.
- Arabic/Unicode and boundary-focused moderation/security checks.

## Partially Implemented Features

- The heuristic rule engine does not provide contextual semantic moderation.
- Browser and disposable-database integration evidence remains limited.

## Environment Configuration

Use the documented local environment placeholders; never commit database credentials.

## Running the Application

Configure a disposable local PHP/MySQL environment, then serve the project through a PHP-capable web server.

## Current Status

Functional prototype. Audited completion: 66% as of 2026-07-22.

## License Status

No license has been selected yet.

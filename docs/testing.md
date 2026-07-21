# Testing

## Automated checks

Run from the project root:

```powershell
Get-ChildItem -File -Filter *.php | ForEach-Object { php -l $_.FullName }
Get-ChildItem tests -File -Filter *.php | ForEach-Object { php -l $_.FullName }
php tests/moderation_test.php
php tests/security_test.php
node --check filter.js
```

The moderation test covers case variation, punctuation boundaries, Arabic diacritics, substring false positives, empty rules, and duplicate rules. The security helper test covers valid and invalid CSRF tokens, active and expired administrator sessions, and output escaping.

## Manual integration checks still required

Use an isolated MySQL database containing only the supplied synthetic rules. Never point tests at production or personal data.

- Confirm a clean post is stored.
- Confirm blocked content is rejected by PHP even with JavaScript disabled.
- Confirm punctuation and case variants are rejected.
- Confirm an unauthenticated request cannot open the rule page or mutate rules.
- Confirm missing and invalid CSRF tokens are rejected.
- Confirm duplicate and empty rules are rejected safely.
- Confirm database errors return generic messages without connection details.
- Confirm session cookies use `Secure` when served over HTTPS.
- Review Arabic false positives and Unicode-confusable bypasses with appropriate native-language expertise.

# Filtering algorithm

The application performs the authoritative moderation decision in PHP before a post is stored. The browser check only provides early feedback and cannot approve content on its own.

## Processing steps

1. Normalize input with Unicode compatibility normalization when PHP's `intl` extension is available.
2. Remove Arabic tatweel and common Arabic combining marks.
3. Apply Unicode-aware lowercase conversion when `mbstring` is available.
4. Collapse repeated whitespace.
5. Escape every database rule before constructing a regular expression.
6. Match only when the phrase is not embedded inside another Unicode letter, number, or underscore sequence.

Rules are loaded through a prepared read query and posts are stored through a prepared insert. Rule changes require an authenticated administrator session and a valid CSRF token.

## Known limitations

- This is deterministic phrase matching, not semantic or contextual moderation.
- Unicode confusables, transliteration, spelling variation, and deliberate character substitution can bypass literal rules.
- Removing Arabic diacritics improves consistency but can increase false positives.
- The public preview endpoint exposes the configured phrase list to the browser. Deployments that treat rules as confidential should remove the preview and keep moderation entirely server-side.
- Large rule sets should be replaced by a bounded, reviewed matching strategy rather than one growing regular expression.
- Human review and an appeal process are necessary for consequential moderation decisions.

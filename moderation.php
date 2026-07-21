<?php
declare(strict_types=1);

function normalizeModerationText(string $text): string
{
    if (class_exists('Normalizer')) {
        $normalized = Normalizer::normalize($text, Normalizer::FORM_KC);
        if (is_string($normalized)) {
            $text = $normalized;
        }
    }

    $text = str_replace("ـ", '', $text);
    $withoutDiacritics = preg_replace('/[\x{064B}-\x{065F}\x{0670}\x{06D6}-\x{06ED}]/u', '', $text);
    if (is_string($withoutDiacritics)) {
        $text = $withoutDiacritics;
    }

    $text = function_exists('mb_strtolower') ? mb_strtolower($text, 'UTF-8') : strtolower($text);
    $collapsed = preg_replace('/\s+/u', ' ', trim($text));

    return is_string($collapsed) ? $collapsed : trim($text);
}

function moderationPattern(array $phrases): ?string
{
    $normalized = [];
    foreach ($phrases as $phrase) {
        $candidate = normalizeModerationText((string) $phrase);
        if ($candidate !== '') {
            $normalized[$candidate] = preg_quote($candidate, '/');
        }
    }

    if ($normalized === []) {
        return null;
    }

    uasort($normalized, static fn (string $left, string $right): int => strlen($right) <=> strlen($left));
    return '/(?<![\p{L}\p{N}_])(?:' . implode('|', $normalized) . ')(?![\p{L}\p{N}_])/iu';
}

function containsBlockedPhrase(string $text, array $phrases): bool
{
    $pattern = moderationPattern($phrases);
    if ($pattern === null) {
        return false;
    }

    return preg_match($pattern, normalizeModerationText($text)) === 1;
}

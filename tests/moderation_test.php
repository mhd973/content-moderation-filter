<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/moderation.php';

$rules = ['blocked phrase', 'كلمة محظورة', 'bad'];
$cases = [
    ['exact phrase', 'This contains blocked phrase here.', true],
    ['case variant', 'This contains BLOCKED PHRASE here.', true],
    ['punctuation boundary', 'This contains (blocked phrase)!', true],
    ['Arabic diacritics', 'هذه كَلِمَة مُحْظُورَة!', true],
    ['substring false positive', 'A badge is allowed.', false],
    ['embedded phrase false positive', 'unblocked phrasebook', false],
    ['clean text', 'A constructive discussion.', false],
];

$failures = [];
foreach ($cases as [$name, $text, $expected]) {
    $actual = containsBlockedPhrase($text, $rules);
    if ($actual !== $expected) {
        $failures[] = sprintf('%s: expected %s, received %s', $name, $expected ? 'true' : 'false', $actual ? 'true' : 'false');
    }
}

if (containsBlockedPhrase('anything', []) !== false) {
    $failures[] = 'empty rules must not block text';
}
if (containsBlockedPhrase('blocked phrase', array_merge($rules, ['blocked phrase'])) !== true) {
    $failures[] = 'duplicate rules must remain deterministic';
}

if ($failures !== []) {
    fwrite(STDERR, implode(PHP_EOL, $failures) . PHP_EOL);
    exit(1);
}

echo 'Moderation tests passed: ' . (count($cases) + 2) . PHP_EOL;

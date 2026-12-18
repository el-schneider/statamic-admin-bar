<?php

declare(strict_types=1);

it('keeps all locale string files in sync with English keys and placeholders', function (): void {
    $langDir = dirname(__DIR__, 2).'/resources/lang';
    /** @var array<string, string> $en */
    $en = require $langDir.'/en/strings.php';
    $enKeys = array_keys($en);

    $files = glob($langDir.'/*/strings.php') ?: [];
    expect(count($files))->toBeGreaterThanOrEqual(7);

    foreach ($files as $file) {
        /** @var array<string, string> $strings */
        $strings = require $file;

        expect(array_keys($strings))->toBe($enKeys);

        foreach ($en as $key => $enValue) {
            expect($strings[$key])->toBeString()->not->toBeEmpty();

            preg_match_all('/:[a-z_]+/', $enValue, $expectedPlaceholders);
            foreach (array_unique($expectedPlaceholders[0]) as $placeholder) {
                expect($strings[$key])->toContain($placeholder);
            }
        }
    }
});

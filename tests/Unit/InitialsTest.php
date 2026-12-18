<?php

declare(strict_types=1);

use ElSchneider\StatamicAdminBar\Support\Initials;

it('builds UTF-8 safe initials', function (string $input, string $expected): void {
    expect(Initials::from($input))->toBe($expected);
})->with([
    'two ascii words' => ['Jonas List', 'JL'],
    'single word' => ['Admin', 'AD'],
    'single character' => ['J', 'JJ'],
    'umlaut word' => ['Über', 'ÜB'],
    'two umlaut words' => ['Änne Öl', 'ÄÖ'],
    'whitespace and empty' => ['   ', '??'],
]);

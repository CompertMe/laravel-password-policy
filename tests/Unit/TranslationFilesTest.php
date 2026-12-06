<?php

it('holds the core\'s keys and sentences in each language (T001-AC13)', function (string $language) {
    $root = __DIR__.'/../..';

    expect(require "{$root}/lang/{$language}/messages.php")
        ->toBe(require "{$root}/vendor/compertme/password-policy/lang/{$language}.php");
})->with(['en', 'ar']);

it('has 11 codes and * (T001-AC13)', function () {
    expect(array_keys(require __DIR__.'/../../lang/en/messages.php'))->toHaveCount(12)->toContain('*');
});

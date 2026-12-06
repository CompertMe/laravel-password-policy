<?php

/** P002-R24's ten rules, read from the PRD. */
function guidelineRules(): array
{
    $prd = file_get_contents(__DIR__.'/../../docs/prd/P002-laravel-bridge--developer-tools.md');
    preg_match('/holding these ten rules, in English[^\n]*\n((?:\s+\d+\. [^\n]+\n){10})/', $prd, $match);
    preg_match_all('/^\s+\d+\. (.+)$/m', $match[1], $rules);

    return $rules[1];
}

it('holds the ten rules of P002-R24 word for word (T004-AC16)', function () {
    $file = file_get_contents(__DIR__.'/../../resources/boost/guidelines/core.blade.php');

    expect(guidelineRules())->toHaveCount(10);

    foreach (guidelineRules() as $n => $rule) {
        expect($file)->toContain(($n + 1).'. '.$rule);
    }
});

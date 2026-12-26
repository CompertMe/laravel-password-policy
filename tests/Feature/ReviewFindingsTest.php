<?php

use CompertMe\LaravelPasswordPolicy\Events\BreachCheckUnavailable;
use CompertMe\LaravelPasswordPolicy\PasswordPolicyRule;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;

/*
 * Findings from the code review of 2026-12-13. Each test states the behaviour
 * the review asks for, so it fails until its finding is fixed.
 */

it('refuses a live check with more words than any sign-up form sends (review: live-check words)', function () {
    enableLiveCheck();

    // 100 distinct values of four 248-character words. With no cap, 4,000 such values
    // (4 MB, under PHP's default post_max_size for JSON) take ~170 MB and ~370 ms to check.
    $words = array_map(
        fn () => implode(' ', array_map(fn () => str_repeat(bin2hex(random_bytes(31)), 4), range(1, 4))),
        range(1, 100),
    );

    $this->postJson('/password-policy/check', ['password' => 'short', 'words' => $words])->assertUnprocessable();
});

it('tells the app when the breach check cannot answer (review: silent fail-open)', function () {
    // The published config screens with the breach check only, and lets passwords through on an outage.
    fakeRange(Http::failedConnection());
    Event::fake([BreachCheckUnavailable::class]);

    expect(messagesFor('correct horse battery staple', PasswordPolicyRule::withoutUserData()))->toBe([]);

    Event::assertDispatchedTimes(BreachCheckUnavailable::class, 1);
});

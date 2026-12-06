<?php

use CompertMe\LaravelPasswordPolicy\PasswordPolicyRule;
use CompertMe\LaravelPasswordPolicy\PolicyFactory;
use CompertMe\PasswordPolicy\PasswordPolicy;
use CompertMe\PasswordPolicy\Rule;
use CompertMe\PasswordPolicy\UserContext;
use CompertMe\PasswordPolicy\Violation;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\File;

it('shows the Arabic sentence for ar_EG (T001-AC14)', function () {
    App::setLocale('ar_EG');

    expect(messagesFor('short', PasswordPolicyRule::for([], [])))
        ->toBe([sentence('too_short', ['min' => 15], 'ar')])
        ->and(sentence('too_short', ['min' => 15], 'ar'))->toContain('15');
});

it('shows the English sentence for en (T001-AC14)', function () {
    App::setLocale('en');

    expect(messagesFor('short', PasswordPolicyRule::for([], [])))->toBe([sentence('too_short', ['min' => 15])]);
});

it('falls back to English for a locale the bridge has no file for (T001-AC14)', function () {
    config(['app.fallback_locale' => 'fr']);
    App::setLocale('fr');

    expect(messagesFor('short', PasswordPolicyRule::for([], [])))->toBe([sentence('too_short', ['min' => 15])]);
});

it('uses the fallback locale before English (T001-AC14)', function () {
    config(['app.fallback_locale' => 'ar']);
    App::setLocale('de');

    expect(messagesFor('short', PasswordPolicyRule::for([], [])))->toBe([sentence('too_short', ['min' => 15], 'ar')]);
});

it('shows the * sentence for a code it has no sentence for (T001-AC15)', function () {
    $factory = app(PolicyFactory::class);
    $base = (new ReflectionProperty($factory, 'base'));
    $base->setValue($factory, PasswordPolicy::fromArray([])->withoutScreening()->withRule(new class implements Rule
    {
        public function check(#[\SensitiveParameter] string $password, UserContext $context): ?Violation
        {
            return new Violation('company_name');
        }
    }));
    (new ReflectionProperty($factory, 'builtFrom'))->setValue($factory, config('password-policy'));

    expect(messagesFor('quiet-harbor-lantern-91', PasswordPolicyRule::for([], [])))->toBe([sentence('*')]);
});

it('shows a published override (T001-AC13)', function () {
    $file = lang_path('vendor/password-policy/en/messages.php');
    File::ensureDirectoryExists(dirname($file));
    File::put($file, "<?php return ['too_short' => 'Too short for us.'];");

    try {
        expect(messagesFor('short', PasswordPolicyRule::for([], [])))->toBe(['Too short for us.']);
    } finally {
        File::deleteDirectory(lang_path('vendor/password-policy'));
    }
});

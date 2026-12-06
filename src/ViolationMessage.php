<?php

declare(strict_types=1);

namespace CompertMe\LaravelPasswordPolicy;

use CompertMe\PasswordPolicy\Violation;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Lang;

/**
 * The sentence for a violation, for the rule and the live check.
 *
 * @internal
 */
final class ViolationMessage
{
    /** App locale, its language, the fallback locale, then English. */
    public static function for(Violation $violation): string
    {
        $locale = App::getLocale();
        $locales = array_values(array_unique([
            $locale,
            explode('_', str_replace('-', '_', $locale))[0],
            Config::string('app.fallback_locale', 'en'),
            'en',
        ]));

        /** @var array<string, string> $params */
        $params = array_map(strval(...), $violation->params);

        foreach (["password-policy::messages.{$violation->code}", 'password-policy::messages.*'] as $key) {
            foreach ($locales as $candidate) {
                if (Lang::hasForLocale($key, $candidate)) {
                    return (string) Lang::get($key, $params, $candidate, false);
                }
            }
        }

        return $violation->code;
    }
}

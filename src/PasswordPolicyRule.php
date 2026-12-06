<?php

declare(strict_types=1);

namespace CompertMe\LaravelPasswordPolicy;

use Closure;
use CompertMe\PasswordPolicy\Exceptions\InvalidConfiguration;
use CompertMe\PasswordPolicy\UserContext;
use CompertMe\PasswordPolicy\Violation;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Lang;
use SensitiveParameter;

/**
 * Runs compertme/password-policy's full check on a password field.
 *
 * Build it with for(), forUser() or withoutUserData(): the user's data is
 * never guessed.
 */
final class PasswordPolicyRule implements ValidationRule
{
    /**
     * @param  list<string>  $words
     * @param  list<string>|null  $hashes  null when not passed
     */
    private function __construct(
        private readonly array $words,
        private readonly ?array $hashes,
        private readonly ?HasPasswordPolicyWords $user,
        private readonly bool $withoutUserData,
    ) {}

    /**
     * The user's words and hashes, current hash first. An empty list is allowed.
     *
     * @param  iterable<string>  $words
     * @param  iterable<string>|null  $hashes
     */
    public static function for(iterable $words, #[SensitiveParameter] ?iterable $hashes = null): self
    {
        return new self(self::list($words), $hashes === null ? null : self::list($hashes), null, false);
    }

    /**
     * The words from the user's passwordPolicyWords(), and the user's hashes.
     * Without hashes, a user model's come from PasswordHistory.
     *
     * @param  iterable<string>|null  $hashes
     */
    public static function forUser(HasPasswordPolicyWords $user, #[SensitiveParameter] ?iterable $hashes = null): self
    {
        return new self([], $hashes === null ? null : self::list($hashes), $user, false);
    }

    /** Runs with no words and no hashes, said explicitly. */
    public static function withoutUserData(): self
    {
        return new self([], [], null, true);
    }

    /** @throws InvalidConfiguration */
    public function validate(string $attribute, #[SensitiveParameter] mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            $fail('validation.string')->translate();

            return;
        }

        $hashes = $this->hashes;

        if (! $this->withoutUserData && $hashes === null && $this->historyIsOn()) {
            $hashes = $this->user instanceof Authenticatable && $this->user instanceof Model
                ? app(PasswordHistory::class)->hashesFor($this->user)
                : throw new InvalidConfiguration(
                    "PasswordPolicyRule needs the user's hashes while history is on. "
                    .'Pass them, or turn history off in config/password-policy.php.'
                );
        }

        $policy = app(PolicyFactory::class)->policy();

        $words = $this->user?->passwordPolicyWords() ?? $this->words;

        $result = $policy->check($value, new UserContext($words, $hashes ?? []));

        foreach ($result->violations() as $violation) {
            $fail(self::message($violation));
        }
    }

    private function historyIsOn(): bool
    {
        return filter_var(Config::get('password-policy.history', true), FILTER_VALIDATE_BOOL);
    }

    /** The sentence for a violation: app locale, its language, the fallback locale, then English. */
    private static function message(Violation $violation): string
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

    /**
     * @param  iterable<string>  $values
     * @return list<string>
     */
    private static function list(iterable $values): array
    {
        $list = [];

        foreach ($values as $value) {
            $list[] = $value;
        }

        return $list;
    }
}

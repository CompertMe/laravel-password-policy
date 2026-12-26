<?php

declare(strict_types=1);

namespace CompertMe\LaravelPasswordPolicy;

use Closure;
use CompertMe\LaravelPasswordPolicy\Events\BreachCheckUnavailable;
use CompertMe\PasswordPolicy\Exceptions\InvalidConfiguration;
use CompertMe\PasswordPolicy\UserContext;
use CompertMe\PasswordPolicy\Violation;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Event;
use SensitiveParameter;
use Stringable;

/**
 * Runs compertme/password-policy's full check on a password field.
 *
 * Build it with for(), forUser() or withoutUserData(): the user's data is
 * never guessed.
 */
final class PasswordPolicyRule implements ValidationRule
{
    /**
     * @param  list<mixed>  $words  as passed: anything that isn't text is skipped in validate()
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
     * @param  iterable<string|Stringable>  $words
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

        // Laravel's `hashed` cast stores a value that already is a hash unchanged, so whoever
        // knows the password behind it could sign in with that, however weak it is. Not
        // Hash::isHashed(): it needs an info() that not every custom driver implements.
        if (password_get_info($value)['algo'] !== null) {
            $fail(ViolationMessage::for(new Violation('password_hash')));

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

        // Words often come straight from the request ($request->name), before their own field
        // rules ran: an array there is that field's error, not this rule's.
        $words = self::text($this->user?->passwordPolicyWords() ?? $this->words);

        $result = $policy->check($value, new UserContext($words, $hashes ?? []));

        // The core sets a reason only when the breach check was unavailable.
        if (($reason = $result->breachCheck()->reason) !== null) {
            Event::dispatch(new BreachCheckUnavailable($reason));
        }

        foreach ($result->violations() as $violation) {
            $fail(ViolationMessage::for($violation));
        }
    }

    /**
     * The values that are text, $request->string('name') included.
     *
     * @internal Shared with the live check.
     *
     * @param  array<mixed>  $words
     * @return list<string|Stringable>
     */
    public static function text(array $words): array
    {
        return array_values(array_filter($words, fn (mixed $word) => is_string($word) || $word instanceof Stringable));
    }

    private function historyIsOn(): bool
    {
        return filter_var(Config::get('password-policy.history', true), FILTER_VALIDATE_BOOL);
    }

    /**
     * @template T
     *
     * @param  iterable<T>  $values
     * @return list<T>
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

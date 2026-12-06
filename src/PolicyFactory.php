<?php

declare(strict_types=1);

namespace CompertMe\LaravelPasswordPolicy;

use CompertMe\PasswordPolicy\Blocklists\FileBlocklist;
use CompertMe\PasswordPolicy\Blocklists\PatternBlocklist;
use CompertMe\PasswordPolicy\BreachCheckers\HaveIBeenPwned;
use CompertMe\PasswordPolicy\Exceptions\InvalidConfiguration;
use CompertMe\PasswordPolicy\OnUnavailable;
use CompertMe\PasswordPolicy\PasswordPolicy;
use GuzzleHttp\Psr7\HttpFactory;
use Illuminate\Contracts\Config\Repository;

/**
 * Builds the policy from config/password-policy.php once per process, and
 * applies the hash algorithm on every check.
 *
 * @internal
 */
final class PolicyFactory
{
    private const KNOWN_DRIVERS = ['bcrypt', 'argon', 'argon2id'];

    private ?PasswordPolicy $base = null;

    public function __construct(private readonly Repository $config) {}

    /** @throws InvalidConfiguration */
    public function policy(): PasswordPolicy
    {
        $base = $this->base ??= $this->build();

        $algorithm = $this->config->get('password-policy.hash_algorithm');
        $maxBytes = $this->config->get('password-policy.max_bytes');

        if ($algorithm !== null) {
            if (! is_string($algorithm)) {
                throw new InvalidConfiguration("password-policy.hash_algorithm must be a string such as 'bcrypt', or null.");
            }

            $policy = $base->withHashAlgorithm($algorithm);

            // max_bytes wins over hash_algorithm; the base holds its value.
            return $maxBytes !== null && $base->maxBytes() !== null
                ? $policy->withMaxBytes($base->maxBytes())
                : $policy;
        }

        if ($maxBytes !== null) {
            return $base;
        }

        $driver = $this->config->get('hashing.driver', 'bcrypt');
        $driver = is_string($driver) ? $driver : '';

        if (! in_array(strtolower($driver), self::KNOWN_DRIVERS, true)) {
            throw new InvalidConfiguration(
                "Laravel's hashing driver '{$driver}' isn't one the password policy knows. "
                .'Set hash_algorithm or max_bytes in config/password-policy.php.'
            );
        }

        return $base->withHashAlgorithm($driver);
    }

    private function build(): PasswordPolicy
    {
        /** @var array<string, mixed> $settings */
        $settings = (array) $this->config->get('password-policy', []);

        $policy = PasswordPolicy::fromArray(array_diff_key($settings, array_flip([
            'hash_algorithm', 'blocklists', 'breach_check',
        ])));

        $blocklists = [];

        foreach ((array) $this->config->get('password-policy.blocklists.files', []) as $path) {
            $blocklists[] = new FileBlocklist(is_string($path) ? $path : throw new InvalidConfiguration(
                'password-policy.blocklists.files must hold file paths.'
            ));
        }

        if ($this->bool('password-policy.blocklists.patterns', true)) {
            $blocklists[] = new PatternBlocklist;
        }

        if ($blocklists !== []) {
            $policy = $policy->withBlocklist(...$blocklists);
        }

        if ($this->bool('password-policy.breach_check.enabled', false)) {
            $onUnavailable = $this->config->get('password-policy.breach_check.on_unavailable');

            if (! in_array($onUnavailable, ['allow', 'reject'], true)) {
                throw new InvalidConfiguration(
                    "password-policy.breach_check.on_unavailable must be 'allow' or 'reject' when the breach check is enabled."
                );
            }

            $timeout = $this->config->get('password-policy.breach_check.timeout', 2);

            if (! (is_int($timeout) || is_float($timeout)) || $timeout <= 0) {
                throw new InvalidConfiguration('password-policy.breach_check.timeout must be a number of seconds greater than 0.');
            }

            $policy = $policy->withBreachCheck(
                new HaveIBeenPwned(
                    new LaravelHttpClient($timeout),
                    new HttpFactory,
                ),
                OnUnavailable::from($onUnavailable),
            );
        }

        return $policy;
    }

    /** Read the way the core's fromArray() reads booleans. */
    private function bool(string $key, bool $default): bool
    {
        $value = $this->config->get($key, $default);

        if (is_bool($value)) {
            return $value;
        }

        if ($value === 1 || $value === 0) {
            return $value === 1;
        }

        return match (is_string($value) ? strtolower(trim($value)) : null) {
            'true', '1' => true,
            'false', '0' => false,
            default => throw new InvalidConfiguration("{$key} must be true or false (or 'true', 'false', '1', '0', 1, 0)."),
        };
    }
}

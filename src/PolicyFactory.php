<?php

declare(strict_types=1);

namespace CompertMe\LaravelPasswordPolicy;

use CompertMe\PasswordPolicy\Blocklists\FileBlocklist;
use CompertMe\PasswordPolicy\Blocklists\PatternBlocklist;
use CompertMe\PasswordPolicy\BreachCheckers\HaveIBeenPwned;
use CompertMe\PasswordPolicy\Exceptions\InvalidConfiguration;
use CompertMe\PasswordPolicy\OnUnavailable;
use CompertMe\PasswordPolicy\PasswordPolicy;
use CompertMe\PasswordPolicy\Rules\NotRecentlyUsed;
use GuzzleHttp\Psr7\HttpFactory;
use Illuminate\Support\Facades\Config;

/**
 * Builds the policy from config/password-policy.php, again only when those
 * settings change, and applies the hash algorithm and the hash verifier on
 * every check. Config is read through the facade, so an Octane request or a
 * queue job sees its own copy.
 *
 * @internal
 */
final class PolicyFactory
{
    /** The keys each group of the bridge's own settings accepts (P001-A1). */
    private const GROUP_KEYS = [
        'blocklists' => ['files', 'patterns'],
        'breach_check' => ['enabled', 'on_unavailable', 'timeout'],
        'live_check' => ['enabled', 'per_minute'],
    ];

    private const KNOWN_DRIVERS = ['bcrypt', 'argon', 'argon2id'];

    private ?PasswordPolicy $base = null;

    /** The settings $base was built from. */
    private mixed $builtFrom = null;

    /** @throws InvalidConfiguration */
    public function policy(): PasswordPolicy
    {
        $base = $this->base();

        $driver = Config::get('hashing.driver', 'bcrypt');
        $driver = is_string($driver) ? $driver : '';
        $known = in_array(strtolower($driver), self::KNOWN_DRIVERS, true);

        $policy = $this->withByteLimit($base, $driver, $known);

        return $known ? $policy : $policy->withHashVerifier(new LaravelHashVerifier);
    }

    /**
     * How many saved hashes a user keeps (the history limit minus the current
     * one), or null while history is off.
     *
     * @throws InvalidConfiguration
     */
    public function historyRowsToKeep(): ?int
    {
        // Building the base checks history and history_limit the core's way.
        $this->base();

        if (! $this->bool('password-policy.history', true)) {
            return null;
        }

        $limit = Config::get('password-policy.history_limit', NotRecentlyUsed::DEFAULT_LIMIT);

        return (is_numeric($limit) ? (int) $limit : NotRecentlyUsed::DEFAULT_LIMIT) - 1;
    }

    /** @throws InvalidConfiguration */
    public function liveCheckEnabled(): bool
    {
        return $this->bool('password-policy.live_check.enabled', false);
    }

    /** @throws InvalidConfiguration */
    public function liveCheckPerMinute(): int
    {
        $perMinute = Config::get('password-policy.live_check.per_minute', 30);

        // env() gives strings: '60' counts as 60.
        if (is_string($perMinute) && preg_match('/^\d+$/', $perMinute) === 1) {
            $perMinute = (int) $perMinute;
        }

        if (! is_int($perMinute) || $perMinute < 1) {
            throw new InvalidConfiguration('password-policy.live_check.per_minute must be a whole number of requests, at least 1.');
        }

        return $perMinute;
    }

    /** @throws InvalidConfiguration */
    private function withByteLimit(PasswordPolicy $base, string $driver, bool $known): PasswordPolicy
    {
        $algorithm = Config::get('password-policy.hash_algorithm');
        $maxBytes = Config::get('password-policy.max_bytes');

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

        if (! $known) {
            throw new InvalidConfiguration(
                "Laravel's hashing driver '{$driver}' isn't one the password policy knows. "
                .'Set hash_algorithm or max_bytes in config/password-policy.php.'
            );
        }

        return $base->withHashAlgorithm($driver);
    }

    /** @throws InvalidConfiguration */
    private function base(): PasswordPolicy
    {
        $settings = Config::get('password-policy', []);

        if ($this->base === null || $this->builtFrom !== $settings) {
            $this->base = $this->build();
            $this->builtFrom = $settings;
        }

        return $this->base;
    }

    private function build(): PasswordPolicy
    {
        /** @var array<string, mixed> $settings */
        $settings = (array) Config::get('password-policy', []);

        foreach (self::GROUP_KEYS as $group => $allowed) {
            $unknown = array_diff(array_keys((array) ($settings[$group] ?? [])), $allowed);

            if ($unknown !== []) {
                throw new InvalidConfiguration(sprintf(
                    'Unknown password-policy.%s setting(s): %s. Allowed: %s.',
                    $group,
                    implode(', ', $unknown),
                    implode(', ', $allowed),
                ));
            }
        }

        $policy = PasswordPolicy::fromArray(array_diff_key($settings, array_flip([
            'hash_algorithm', 'blocklists', 'breach_check', 'live_check',
        ])));

        $blocklists = [];

        foreach ((array) Config::get('password-policy.blocklists.files', []) as $path) {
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

        if ($this->bool('password-policy.breach_check.enabled', true)) {
            $onUnavailable = Config::get('password-policy.breach_check.on_unavailable');

            if (! in_array($onUnavailable, ['allow', 'reject'], true)) {
                throw new InvalidConfiguration(
                    "password-policy.breach_check.on_unavailable must be 'allow' or 'reject' when the breach check is enabled."
                );
            }

            $timeout = Config::get('password-policy.breach_check.timeout', 2);

            if (is_string($timeout) && is_numeric($timeout)) {
                $timeout = (float) $timeout;
            }

            // Guzzle hands cURL whole milliseconds, and 0 there means no deadline at all.
            if (! (is_int($timeout) || is_float($timeout)) || ! is_finite((float) $timeout) || $timeout < 0.001) {
                throw new InvalidConfiguration('password-policy.breach_check.timeout must be a number of seconds, at least 0.001.');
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
        $value = Config::get($key, $default);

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

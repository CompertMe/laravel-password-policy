<?php

declare(strict_types=1);

namespace CompertMe\LaravelPasswordPolicy;

use CompertMe\PasswordPolicy\Exceptions\InvalidConfiguration;
use CompertMe\PasswordPolicy\Severity;
use Illuminate\Console\Command;
use Illuminate\Validation\Rules\Password;

/** Checks the password policy's settings, its blocklists and Laravel's default password rule. */
final class CheckCommand extends Command
{
    private const COMPOSITION = ['mixedCase', 'letters', 'numbers', 'symbols'];

    protected $signature = 'password-policy:check';

    protected $description = "Check the password policy's settings, blocklists and Laravel's default password rule";

    public function handle(PolicyFactory $factory): int
    {
        try {
            $policy = $factory->policy();
            $policy->warmUp();

            if ($factory->liveCheckEnabled()) {
                $factory->liveCheckPerMinute();
            }
        } catch (InvalidConfiguration $e) {
            $this->components->error($e->getMessage());

            return self::FAILURE;
        }

        $this->components->info('Every blocklist loaded.');

        foreach ($policy->diagnostics() as $diagnostic) {
            $line = "[{$diagnostic->code}] {$diagnostic->message}";
            $diagnostic->severity === Severity::Error ? $this->components->error($line) : $this->components->warn($line);
        }

        $this->checkLaravelDefaultRule();

        return self::SUCCESS;
    }

    private function checkLaravelDefaultRule(): void
    {
        $default = Password::$defaultCallback;

        if ($default === null) {
            return;
        }

        $rule = is_callable($default) ? $default() : $default;

        if ($rule === null) {
            $this->components->warn(
                "Laravel's default password rule is empty in this environment: composition rules are checked "
                .'only where the app runs in production. Run this command there too.'
            );

            return;
        }

        // Another kind of rule: its settings can't be read (T003-Q7).
        if (! $rule instanceof Password) {
            return;
        }

        $found = array_keys(array_filter(
            array_intersect_key($rule->appliedRules(), array_flip(self::COMPOSITION)),
        ));

        if ($found !== []) {
            $this->components->warn(
                "Laravel's default password rule (Password::defaults()) asks for composition rules: "
                .implode(', ', $found).'. NIST SP 800-63B asks verifiers not to; use PasswordPolicyRule instead.'
            );
        }
    }
}

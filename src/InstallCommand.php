<?php

declare(strict_types=1);

namespace CompertMe\LaravelPasswordPolicy;

use Closure;
use Composer\InstalledVersions;
use Illuminate\Console\Command;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\select;

/** Asks the setup questions, then writes the config and the history migration, all at the end. */
final class InstallCommand extends Command
{
    private const KNOWN_DRIVERS = ['bcrypt', 'argon', 'argon2id'];

    private const DONT_KNOW = 'dont-know';

    protected $signature = 'password-policy:install';

    protected $description = 'Ask the password policy setup questions, then write the config and the history migration';

    public function handle(): int
    {
        $path = config_path('password-policy.php');

        if (is_file($path) && ! $this->answer(fn () => confirm('Overwrite config/password-policy.php? Your changes in it are lost.', default: false), false)) {
            $this->components->info('Nothing changed.');

            return self::FAILURE;
        }

        // Each line of the package's config file, as found there once, and what replaces it.
        $lines = [];

        $breach = $this->answer(fn () => confirm('Turn on the breach check (Have I Been Pwned)?', default: true), true);
        $lines["'enabled' => true,"] = "'enabled' => ".var_export($breach, true).',';

        if ($breach) {
            $outage = $this->answer(fn () => select("When the breach service can't answer:", ['allow' => 'allow', 'reject' => 'reject'], default: 'allow'), 'allow');
            $lines["'on_unavailable' => 'allow',"] = "'on_unavailable' => ".var_export($outage, true).',';
        }

        $driver = config('hashing.driver');

        if (! in_array($driver, self::KNOWN_DRIVERS, true)) {
            $algorithm = $this->answer(fn () => select(
                "Which algorithm does your '".(is_string($driver) ? $driver : '')."' hashing driver use?",
                ['bcrypt' => 'bcrypt', 'argon2id' => 'argon2id', 'argon' => 'argon', self::DONT_KNOW => "I don't know"],
                default: self::DONT_KNOW,
            ), self::DONT_KNOW);

            if ($algorithm === self::DONT_KNOW) {
                $this->components->error('Set hash_algorithm in config/password-policy.php, then run password-policy:install again.');

                return self::FAILURE;
            }

            $lines["'hash_algorithm' => null,"] = "'hash_algorithm' => ".var_export($algorithm, true).',';
        }

        $hashedForm = $this->answer(fn () => select('How does your app hash passwords for history?', [
            'typed' => 'typed: as the user typed them, as Laravel does',
            'nfc' => 'nfc',
            'unknown' => 'unknown: both forms',
        ], default: 'typed'), 'typed');
        $lines["'hashed_form' => 'unknown',"] = "'hashed_form' => ".var_export($hashedForm, true).',';

        $history = $this->answer(fn () => confirm('Use the password history table?', default: true), true);
        $lines["'history' => true,"] = "'history' => ".var_export($history, true).',';

        if ($history) {
            $limit = $this->answer(fn () => select('How many passwords are checked, the current one included?', ['3' => '3', '5' => '5', '10' => '10'], default: '5'), '5');
            $lines["'history_limit' => 5,"] = "'history_limit' => ".(int) $limit.',';
        }

        $liveCheck = $this->answer(fn () => confirm('Turn on the live check route?', default: false), false);
        $lines["'enabled' => false,"] = "'enabled' => ".var_export($liveCheck, true).',';

        if ($liveCheck) {
            $perMinute = $this->answer(fn () => select('Live-check requests a minute per IP address:', ['15' => '15', '30' => '30', '60' => '60'], default: '30'), '30');
            $lines["'per_minute' => 30,"] = "'per_minute' => ".(int) $perMinute.',';
        }

        $words = $this->appWords();

        if ($words !== [] && $this->answer(fn () => confirm("Refuse passwords built from '".implode("', '", $words)."'?", default: true), true)) {
            $lines["'context_words' => [],"] = "'context_words' => [".implode(', ', array_map(fn (string $word) => var_export($word, true), $words)).'],';
        }

        // Every question is answered: write now.
        file_put_contents($path, strtr((string) file_get_contents(__DIR__.'/../config/password-policy.php'), $lines));

        if ($history && glob(database_path('migrations/*_create_password_history_table.php')) === []) {
            $this->call('vendor:publish', ['--tag' => 'password-policy-migrations']);
        }

        config(['password-policy' => require $path]);

        if ($history) {
            $this->components->info("Call \$user->rememberPassword() before you store a new password hash: see Password history in the package's README.");
        }

        $code = $this->call('password-policy:check');

        if (! InstalledVersions::isInstalled('laravel/boost')) {
            $this->components->info("Install Laravel Boost (composer require laravel/boost --dev, then php artisan boost:install) to give AI agents this package's guidelines.");
        }

        return $code;
    }

    /**
     * The answer, or the preselected one without asking under --no-interaction.
     *
     * @template T
     *
     * @param  Closure(): T  $ask
     * @param  T  $preselected
     * @return T
     */
    private function answer(Closure $ask, mixed $preselected): mixed
    {
        return $this->input->isInteractive() ? $ask() : $preselected;
    }

    /**
     * The app's name and the host of its URL without a leading www., blanks left out, each once.
     *
     * @return list<string>
     */
    private function appWords(): array
    {
        $name = config('app.name');
        $url = config('app.url');
        $host = is_string($url) ? parse_url($url, PHP_URL_HOST) : null;

        $words = [
            is_string($name) ? trim($name) : '',
            is_string($host) ? (string) preg_replace('/^www\./i', '', $host) : '',
        ];

        return array_values(array_unique(array_filter($words, fn (string $word) => $word !== '')));
    }
}

# Laravel Password Policy

Laravel validation rule for [compertme/password-policy](https://github.com/compertme/password-policy): NIST SP 800-63B password checks with your app's config, translations and HTTP client.

## Requirements

- PHP 8.2 or later
- Laravel 12 or 13

## Install

```bash
composer require compertme/laravel-password-policy
```

Publish the config, and the translations if you want to change the messages:

```bash
php artisan vendor:publish --tag=password-policy-config
php artisan vendor:publish --tag=password-policy-translations
```

## Install command

```bash
php artisan password-policy:install
```

It asks the setup questions, every one a choice, then writes `config/password-policy.php` and, if you use the history table, publishes its migration. Nothing is written until the last answer, so stopping it halfway changes nothing.

| Question | Asked when | Preselected |
| --- | --- | --- |
| Overwrite `config/password-policy.php`? | the config is already published | no |
| Turn on the breach check? | always | yes |
| When the breach service can't answer: `allow` or `reject` | the breach check is on | `allow` |
| Which algorithm does your hashing driver use? | `hashing.driver` isn't `bcrypt`, `argon` or `argon2id` | I don't know (stops: set `hash_algorithm` yourself) |
| How does your app hash passwords for history? `typed`, `nfc`, `unknown` | always | `typed` |
| Use the password history table? | always | yes |
| How many passwords are checked, the current one included? 3, 5, 10 | the history table is on | 5 |
| Turn on the live check route? | always | no |
| Live-check requests a minute per IP address: 15, 30, 60 | the live check is on | 30 |
| Refuse passwords built from your app's name and domain? | `app.name` or `app.url` is set | yes |

Then it runs `password-policy:check` and exits with its code. With `--no-interaction` every question takes its preselected answer; it stops, writing nothing, when the config is already published or the hashing driver is a custom one.

It doesn't ask about blocklist files: with the breach check off, add one in the config, or the check fails.

## Config

`config/password-policy.php` holds the core's settings under the core's names (`min_length`, `max_length`, `history`, `context_words` and the rest), plus two groups:

- `blocklists`: `files`, a list of blocklist file paths, and `patterns`, the pattern blocklist (on by default).
- `breach_check`: `enabled` (on in the published config), `on_unavailable` (`'allow'` in the published config, or `'reject'`; required while the check is on) and `timeout` in seconds. The check uses Laravel's HTTP client, so `Http::fake()` works in your tests.

The policy needs a blocklist file or the breach check: the pattern blocklist alone isn't enough. With the breach check off and no blocklist file, every check throws `InvalidConfiguration`.

### Minimum length

Keep `min_length` at 15. Lower it to 8 only when every login with the password needs a second factor that the user can't turn off.

### Hash algorithm

The byte limit follows Laravel's `hashing.driver` (`bcrypt`, `argon` or `argon2id`). With a custom driver, set `hash_algorithm` or `max_bytes`.

## The rule

Pass the user's data, or say there is none:

```php
use CompertMe\LaravelPasswordPolicy\PasswordPolicyRule;

// Words and hashes, current hash first. An empty list is allowed.
PasswordPolicyRule::for([$request->name, $request->email], []);

// Words from the user model (implement HasPasswordPolicyWords), and hashes.
PasswordPolicyRule::forUser($user, [$user->getAuthPassword()]);

// Words and the saved hashes, for a user model. Needs the migration from Password history.
PasswordPolicyRule::forUser($user);

// No user data, said explicitly.
PasswordPolicyRule::withoutUserData();
```

The hashes are needed while `history` is on in the config: pass them, or use `forUser($user)` once the history table exists.

```php
use CompertMe\LaravelPasswordPolicy\HasPasswordPolicyWords;

class User extends Authenticatable implements HasPasswordPolicyWords
{
    public function passwordPolicyWords(): array
    {
        return [$this->name, $this->email];
    }
}
```

Every problem gets its own message, all at once.

## Starter kits

If your app is built on a Laravel starter kit, replace Laravel's default password rule (`Password::defaults()`) with `PasswordPolicyRule` wherever a password is set: registration, password reset and password update.

```php
// Registration: no user yet, so no hashes.
'password' => ['required', 'string', 'confirmed', PasswordPolicyRule::for([$input['name'], $input['email']], [])],

// Password reset and password update: the user's words and hashes.
// Without the history table (see Password history), pass [$user->getAuthPassword()] as the hashes.
'password' => ['required', 'string', 'confirmed', PasswordPolicyRule::forUser($user)],
```

## Password history

Publish the migration and run it:

```bash
php artisan vendor:publish --tag=password-policy-migrations
php artisan migrate
```

The `password_history` table's `user_id` is a `foreignId` on `users`. If your users have UUID or ULID keys, change `foreignId` to `foreignUuid` or `foreignUlid` in the published migration before you run it. Deleting a user removes their rows; a soft delete keeps them.

Add the trait to the user model:

```php
use CompertMe\LaravelPasswordPolicy\HasPasswordHistory;

class User extends Authenticatable implements HasPasswordPolicyWords
{
    use HasPasswordHistory;
}
```

The package saves nothing on its own. Wherever a password changes, call `rememberPassword()` before the new password is stored, inside one `DB::transaction()` with the change. It saves the hash being replaced, and keeps `history_limit` minus one saved hashes per user.

Right after install the table is empty, so only each user's current password is known; earlier passwords are caught once users change them.

Fortify's `UpdateUserPassword` action (`app/Actions/Fortify/UpdateUserPassword.php`):

```php
DB::transaction(function () use ($user, $input) {
    $user->rememberPassword();
    $user->forceFill(['password' => Hash::make($input['password'])])->save();
});
```

Fortify's `ResetUserPassword` action (`app/Actions/Fortify/ResetUserPassword.php`), in `reset()`:

```php
DB::transaction(function () use ($user, $input) {
    $user->rememberPassword();
    $user->forceFill(['password' => Hash::make($input['password'])])->save();
});
```

The starter kit's `SecurityController::update()` (`app/Http/Controllers/Settings/SecurityController.php`):

```php
DB::transaction(function () use ($request) {
    $request->user()->rememberPassword();
    $request->user()->update(['password' => $request->password]);
});
```

`PasswordPolicyRule::forUser($user)` reads the current hash and the saved ones. Without the trait, use `app(PasswordHistory::class)->remember($user)` and `hashesFor($user)`.

With a hashing driver other than `bcrypt`, `argon` and `argon2id`, the history check uses Laravel's `Hash::check()`; a hash the hasher refuses counts as no match.

## Live check

A route for feedback while the user types. It runs the quick rules only: length, blocklists, the user's words. It skips history and the breach check.

Passing the live check is not final. The full check runs when the form is submitted, with `PasswordPolicyRule`.

Turn it on in `config/password-policy.php`, and change the limit of requests a minute per IP address there too:

```php
'live_check' => [
    'enabled' => true,
    'per_minute' => 30,
],
```

The route is `POST /password-policy/check` (named `password-policy.check`), on the `web` middleware group, so send the CSRF token as your forms do. Guests can call it. Send `password`, and the user's words in `words`:

```json
{"password": "mona", "words": ["Mona Hassan", "mona@example.com"]}
```

For a logged-in user, the words from `passwordPolicyWords()` are added. The answer:

```json
{"passed": false, "violations": [{"code": "too_short", "params": {"min": 15}, "message": "The password must be at least 15 characters long. Spaces at the start or end don't count."}]}
```

A request over the limit gets `429`. With `live_check.enabled` false, the route doesn't exist. If you cache routes, run `php artisan route:cache` again after turning it on or off.

## Check command

```bash
php artisan password-policy:check
```

It builds the policy from your config, loads every blocklist, and prints the policy's diagnostics, such as the byte limit of bcrypt. It also warns when Laravel's default password rule (`Password::defaults()`) asks for composition rules, which NIST SP 800-63B asks verifiers not to. Where that rule is empty, as the starter kits' is outside production, it says so: run the command in production too.

It exits with `1` when the config can't build a policy, and `0` otherwise.

## AI agents

The package ships guidelines for [Laravel Boost](https://github.com/laravel/boost) in `resources/boost/guidelines/core.blade.php`: ten rules for AI agents working in your app, such as saving the old hash on every password change and never asking for composition rules. Boost adds them to your agent files when you run `php artisan boost:install` or `boost:update`. Without Boost, `password-policy:install` says how to install it.

## Messages

English and Arabic are included. A locale such as `ar_EG` uses the `ar` sentences; a language with no sentences falls back to your fallback locale, then English. To change a sentence, edit the published file in `lang/vendor/password-policy`.

## Licence

MIT. See [LICENSE](LICENSE).

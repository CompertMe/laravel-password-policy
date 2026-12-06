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

// No user data, said explicitly.
PasswordPolicyRule::withoutUserData();
```

The hashes are needed while `history` is on in the config.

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

// Password reset and password update: the user's words and current hash.
'password' => ['required', 'string', 'confirmed', PasswordPolicyRule::forUser($user, [$user->getAuthPassword()])],
```

## Messages

English and Arabic are included. A locale such as `ar_EG` uses the `ar` sentences; a language with no sentences falls back to your fallback locale, then English. To change a sentence, edit the published file in `lang/vendor/password-policy`.

## Licence

MIT. See [LICENSE](LICENSE).

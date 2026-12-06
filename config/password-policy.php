<?php

/*
|--------------------------------------------------------------------------
| Password policy
|--------------------------------------------------------------------------
|
| How PasswordPolicyRule checks new passwords. The defaults follow NIST
| SP 800-63B: no "one uppercase, one digit" rules, a long minimum, and
| a check against known passwords. `php artisan password-policy:install`
| writes this file from a few questions, and `php artisan
| password-policy:check` tells you if a setting falls short of NIST.
|
| A typo in a key or a wrong type throws InvalidConfiguration, naming
| the key. The top-level keys are compertme/password-policy's settings;
| its README ("Settings") has the full detail on each one.
|
*/

return [

    /*
    |--------------------------------------------------------------------------
    | Length
    |--------------------------------------------------------------------------
    |
    | Counted in characters, not bytes. Spaces at the start or end and
    | invisible characters don't count toward the minimum.
    |
    | min_length: keep it at 15. Lower it to 8 only when every login with
    | the password also needs a second factor the user can't turn off.
    |
    | max_length: stops huge input. NIST asks you to allow at least 64.
    |
    */

    'min_length' => 15,
    'max_length' => 128,

    /*
    |--------------------------------------------------------------------------
    | Hash limits
    |--------------------------------------------------------------------------
    |
    | bcrypt reads only the first 72 bytes of a password, so a longer one
    | is refused rather than cut short. Argon2 has no such limit.
    |
    | hash_algorithm: null follows Laravel's hashing.driver (bcrypt, argon
    | or argon2id). With a custom driver, set 'bcrypt', 'argon2id' or
    | 'argon' here, or the policy can't be built.
    |
    | max_bytes: a number replaces the algorithm's byte limit; null keeps it.
    |
    */

    'hash_algorithm' => null,
    'max_bytes' => null,

    /*
    |--------------------------------------------------------------------------
    | Password history
    |--------------------------------------------------------------------------
    |
    | history: refuse a password the user had recently. While it's on, the
    | rule needs the user's hashes: use PasswordPolicyRule::forUser($user)
    | with the history table, or pass the hashes yourself. Old hashes are
    | saved only where you call $user->rememberPassword() (see the README,
    | "Password history").
    |
    | history_limit: how many passwords are compared, the current one
    | included. Each one costs a slow hash check.
    |
    | hashed_form: how your app hashes passwords. 'typed' (as typed, which
    | is what Laravel does), 'nfc' (Unicode NFC first), or 'unknown', which
    | tries both forms and so costs up to three hash checks per old password.
    |
    */

    'history' => true,
    'history_limit' => 5,
    'hashed_form' => 'unknown',

    /*
    |--------------------------------------------------------------------------
    | Words tied to the user and the app
    |--------------------------------------------------------------------------
    |
    | context_words: words refused for every user, such as your app's name
    | or domain. The user's own words (name, email) come from the rule.
    |
    | context_min_word_length: user words shorter than this are ignored.
    | A whole value, such as the full name, always counts.
    |
    | context_substrings: false refuses a password that IS a word
    | ('Acme Widgets'); true also refuses one that contains it
    | ('acmewidgets2026').
    |
    | leet_speak: also read p@ssw0rd as password, for the blocklists and
    | the words above.
    |
    */

    'context_words' => [],
    'context_min_word_length' => 4,
    'context_substrings' => false,
    'leet_speak' => true,

    /*
    |--------------------------------------------------------------------------
    | Extra strictness
    |--------------------------------------------------------------------------
    |
    | character_runs: null allows runs inside a password, as NIST asks.
    | A number, 3 or more, refuses that many repeated or sequential
    | characters in a row anywhere (Summer1234!).
    |
    | strict_nist: true throws InvalidConfiguration while any setting falls
    | short of NIST, such as bcrypt's byte limit. Off by default, since
    | bcrypt is PHP's and Laravel's default hasher.
    |
    */

    'character_runs' => null,
    'strict_nist' => false,

    /*
    |--------------------------------------------------------------------------
    | Legacy login limits
    |--------------------------------------------------------------------------
    |
    | This package's rule never reads these. They're for code that checks
    | login input with the core policy after you lowered max_length or added
    | a byte limit on an app with users: see the core README, "Changing
    | limits on a live app". legacy_login_max_bytes needs
    | legacy_login_max_length.
    |
    */

    'legacy_login_max_length' => null,
    'legacy_login_max_bytes' => null,

    /*
    |--------------------------------------------------------------------------
    | Blocklists
    |--------------------------------------------------------------------------
    |
    | The policy needs a blocklist file or the breach check below. The
    | patterns alone aren't enough: with neither, every check throws
    | InvalidConfiguration.
    |
    */

    'blocklists' => [
        // Paths to text files, one refused password per line,
        // e.g. storage_path('app/common-passwords.txt').
        'files' => [],

        // Refuse passwords that are one character repeated (aaaa) or a
        // sequence (1234, abcd), with no file needed.
        'patterns' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Breach check
    |--------------------------------------------------------------------------
    |
    | Refuses passwords found in data breaches, through Have I Been Pwned.
    | Only the first 5 characters of the password's SHA-1 hash are sent; the
    | password never leaves your server. It uses Laravel's HTTP client, so
    | Http::fake() works in your tests.
    |
    */

    'breach_check' => [
        'enabled' => true,

        // When the service is down or times out: 'allow' accepts the
        // password (the other rules still run), 'reject' refuses it.
        'on_unavailable' => 'allow',

        // Seconds to wait for the service.
        'timeout' => 2,
    ],

    /*
    |--------------------------------------------------------------------------
    | Live check
    |--------------------------------------------------------------------------
    |
    | POST /password-policy/check, for showing problems while the user
    | types. It runs the quick rules only (length, blocklists, words) and
    | skips history and the breach check, so passing it isn't final: the
    | rule runs the full check when the form is sent. With it off, the route
    | doesn't exist. After changing it, run route:cache again if you cache
    | routes.
    |
    */

    'live_check' => [
        'enabled' => false,

        // Requests a minute per IP address; more get a 429.
        'per_minute' => 30,
    ],

];

<?php

/*
 * Settings for compertme/laravel-password-policy.
 *
 * The top-level keys are compertme/password-policy's own settings, with its
 * names and recommended values; see its README, "From a config array".
 */

return [

    'min_length' => 15,
    'max_length' => 128,

    // null: read from Laravel's hashing.driver on every check (bcrypt, argon,
    // argon2id). Set it when the driver is a custom one.
    'hash_algorithm' => null,

    // A number overrides the hash algorithm's byte limit; null leaves it.
    'max_bytes' => null,

    'leet_speak' => true,
    'history' => true,
    'history_limit' => 5,

    // 'typed', 'nfc' or 'unknown': the form your app hashes passwords in.
    'hashed_form' => 'unknown',

    // Words checked for every user, such as your service's name.
    'context_words' => [],
    'context_min_word_length' => 4,
    'context_substrings' => false,
    'character_runs' => null,
    'strict_nist' => false,
    'legacy_login_max_length' => null,
    'legacy_login_max_bytes' => null,

    'blocklists' => [
        // Paths to blocklist files, one password per line.
        'files' => [],

        // Repeated and sequential passwords such as aaaa and 1234.
        'patterns' => true,
    ],

    'breach_check' => [
        // Have I Been Pwned: only the first 5 characters of the password's
        // SHA-1 hash are sent.
        'enabled' => true,

        // 'allow' or 'reject': what happens when the service can't answer.
        // Required while the breach check is enabled.
        'on_unavailable' => 'allow',

        // Seconds to wait for the service.
        'timeout' => 2,
    ],

    'live_check' => [
        // POST /password-policy/check: the quick check while the user types.
        // Passing it is not final; the rule runs the full check on submit.
        'enabled' => false,

        // Requests a minute per IP address.
        'per_minute' => 30,
    ],

];

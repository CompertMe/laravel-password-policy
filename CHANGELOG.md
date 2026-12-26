# Changelog

All notable changes to this package are listed here. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and versions follow [Semantic Versioning](https://semver.org/spec/v2.0.0.html). For versions before 1.2.0, see the [tags](https://github.com/CompertMe/laravel-password-policy/tags).

## [1.2.0] - 2026-12-26

Requires `compertme/password-policy` 1.1, which refuses a few more passwords: see its [CHANGELOG](https://github.com/CompertMe/password-policy/blob/v1.1.0/CHANGELOG.md).

### Added

- The `Events\BreachCheckUnavailable` event, dispatched when the breach check gives no usable result, with the reason only.

### Changed

- The live check takes at most 20 `words`; more get a `422`.
- `PasswordPolicyRule` refuses a password that PHP recognizes as a bcrypt or Argon2 hash, which Laravel's `hashed` cast would store unchanged.
- The README hashes the new password before the transaction, which holds the locks for less time, and puts `bail` first in the password rules. Apps that copied the earlier examples keep working.

### Fixed

- Users who change their password at the same moment no longer deadlock on MySQL.
- When a history row can't be saved, the error no longer holds the user's password hash.
- A word given as `$request->string('name')` is now compared with the password; it was skipped before.
- The live check no longer fails when `passwordPolicyWords()` returns a value that isn't text.

[1.2.0]: https://github.com/CompertMe/laravel-password-policy/releases/tag/v1.2.0

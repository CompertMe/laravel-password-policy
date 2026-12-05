# P001 Laravel bridge

| Field | Value |
| --- | --- |
| ID | P001 |
| Status | Accepted |
| Area | The whole bridge package |
| Created | 2026-12-05 |
| Related | Core package `compertme/password-policy` 1.0.1: its P001 (core P001-Q3: Laravel support in a separate package), TDR-001 and TDR-009. Retires the core P001 item "Needs TDR: pre-hashing before bcrypt, in the Laravel bridge" (P001-Q15) |
| Approved by | CompertMe, 2026-12-05 |

## Context

The core package `compertme/password-policy` says whether a password is acceptable and, if not, why, and needs no framework (S1, S2). Its own records leave Laravel support to a separate package that requires it (S3, S4). A Laravel app that uses the core today has to write the glue itself: build the policy from a config array (S8), translate the result's codes with its own translator (S17), and pass the user's words and history hashes on every check (S5). Laravel's React starter kit sets a default password rule that, in production, asks for mixed case, letters, numbers and symbols (S6); the core follows NIST SP 800-63B rev 4 (S2), which asks verifiers not to demand such rules (S1). The core never stores history, so an app that wants the history check also has to keep the old hashes somewhere (S5).

## Decision

A separate package, `compertme/laravel-password-policy`, that wires the core's validation into Laravel: a validation rule, a config file, translations, a history table, a live-check route and a check command (P001-Q1, P001-Q2, P001-Q17). It only validates passwords: it never changes how the app hashes, stores or checks passwords at login (P001-Q14, S7).

## Rules

**Scope**

- **P001-R1** The bridge never changes how the app hashes passwords, stores them in the user's record, or checks them at login (P001-Q14, S7).
- **P001-R2** The bridge supports Laravel 12 and 13 (P001-Q7).

**Config**

- **P001-R3** The app can publish one config file that holds every setting the core accepts from a config array, with the core's names, defaults and errors (S7, S8, P001-Q24).
- **P001-R4** The config file also holds screening: blocklist files, the pattern blocklist on or off, and the breach check on or off, which uses Laravel's HTTP client (P001-Q11).
- **P001-R5** The breach check's choice for an outage (allow or reject) has no default: turning the breach check on without it is a configuration error (P001-Q11, S9, P001-Q24).

**Validation rule**

- **P001-R6** A validation rule runs the core's full check on the field's value when the form is submitted and, when it fails, gives one message per problem found, all at once (S7, S12, P001-Q18).
- **P001-R7** The developer passes the user's words and history hashes to the rule each time it is used; the bridge never reads column names from config and never guesses them (P001-Q3).
- **P001-R8** Using the rule without user data must be said explicitly; a rule given neither user data nor that statement is a configuration error, never a silent skip (P001-Q3).
- **P001-R9** The bridge offers an optional method the developer adds to the user model to return that user's words, and a way to get a user's hashes: the current password's hash first, then the history table's hashes, newest first (P001-Q3).
- **P001-R10** History hashes are compared with the core's own verifier by default; the developer can choose in the config to compare them through the app's Laravel hasher instead, which only reads them (P001-Q25, S7).
- **P001-R11** With the Laravel hasher chosen, a hash it refuses, such as one made with another algorithm, counts as no match, and the check goes on with the next hash (P001-Q12).

**Messages**

- **P001-R12** Each of the core's 11 violation codes has a message in English and in Arabic, as Laravel translations the app can publish and override (P001-Q10, S10, P001-Q24).
- **P001-R13** Messages follow the app's locale, and a regional locale falls back to its language (P001-Q18).

**History table**

- **P001-R14** The bridge ships a table that holds each user's previous password hashes; the current hash is read from the user, never from the table (P001-Q16, P001-Q18).
- **P001-R15** The developer chooses how rows are saved: automatically whenever a user's password changes, or only when the app calls the bridge (P001-Q4).
- **P001-R16** That choice has no default: using the history table without making it is a configuration error (P001-Q23).
- **P001-R17** When a password change is saved, the hash it replaces is the row added (P001-Q18).
- **P001-R18** A new hash of the same password, such as Laravel's rehash at login, adds no row (P001-Q19).
- **P001-R19** The table keeps, per user, the history limit from the config minus one row; when a new row goes past it, the oldest rows are deleted (P001-Q5).
- **P001-R20** Deleting a user deletes that user's rows (P001-Q5).
- **P001-R21** The README says that after install only the current password is known, until users change their passwords, since older ones were never stored (P001-Q3, S18).

**Live check**

- **P001-R22** A route runs the core's quick check while the user types; it is off until the developer turns it on in the config, and while off the route does not exist (P001-Q2, P001-Q21, P001-Q24).
- **P001-R23** Anyone can call the route, guests included (P001-Q6).
- **P001-R24** The route takes the user's words from the request; for a logged-in user, the words from the user model method are added (P001-Q20).
- **P001-R25** The route is rate-limited per IP address, 30 requests a minute by default, and the app can change the number in the config (P001-Q6, P001-Q8).
- **P001-R26** The route answers whether the password passed, and each problem's code and params as in the core's JSON, with its message in the app's locale (P001-Q22, S11).
- **P001-R27** The README says passing the live check is not final, and the full check runs when the form is submitted (S12, P001-Q24).

**Check command**

- **P001-R28** An Artisan command prints the policy's diagnostics, loads every blocklist, and warns when Laravel's default password rule asks for composition rules (P001-Q2, P001-Q9, S19).
- **P001-R29** The command ends with a non-zero exit code when loading the policy throws a configuration error, and with zero otherwise (P001-Q18).
- **P001-R30** The README tells apps built on a Laravel starter kit to replace Laravel's default password rule with the bridge's rule (P001-Q9, S6).

## Examples

| History limit in config | Rows kept per user | Hashes checked |
| --- | --- | --- |
| 5 | 4 | current + 4 rows (P001-R19, P001-R9) |
| 1 | 0 | current only (P001-R19, P001-R9) |

| Event | Row added to history |
| --- | --- |
| User changes the password | yes, the replaced hash (P001-R17) |
| Laravel rehashes the same password at login | no (P001-R18) |

## Not doing

- Hashing passwords, pre-hashing before bcrypt, changing how passwords are stored in the user's record, or changing login (P001-Q14, S7).
- The core P001 item "Needs TDR: pre-hashing before bcrypt, in the Laravel bridge": retired, since the bridge does no pre-hashing (P001-Q15, P001-Q14).
- Reading the user's words from config column names (P001-Q3).
- Laravel 11 or older (P001-Q7).
- Editing the app's own files, such as a starter kit's password rules: the README and the check command tell the developer instead (P001-Q9).
- Languages other than English and Arabic (P001-Q10).

## Acceptance criteria

- [ ] After install, with the rule in use, the app's hashing driver, its stored hashes and its login give the same results as before (P001-R1).
- [ ] The test suite passes on Laravel 12 and on Laravel 13 (P001-R2).
- [ ] Each core config key set in the published file reaches the policy; an unknown key fails with an error naming it (P001-R3).
- [ ] With a blocklist file set in the config, a password on it fails with `blocklisted`; with the pattern blocklist on, `aaaaaaaaaaaaaaaa` fails (P001-R4).
- [ ] The breach check turned on without an outage choice is a configuration error; with a choice, it runs over Laravel's HTTP client (P001-R4, P001-R5).
- [ ] A short password that is also the user's name gives two messages on the field (P001-R6).
- [ ] The rule used without user data and without the explicit statement throws a configuration error; with the statement, it runs (P001-R7, P001-R8).
- [ ] The user model method's words reach the check; the hashes come back current first, then history rows newest first (P001-R9).
- [ ] A password matching the current hash or a history row fails with `recently_used`, with the default verifier and with the Laravel hasher chosen; the Laravel hasher is used only when chosen (P001-R10).
- [ ] With the Laravel hasher chosen, a history row made with Argon2 in a bcrypt app gives no error, and a match in a later bcrypt row still fails the password (P001-R11).
- [ ] Each of the 11 codes has an English and an Arabic message; a published override replaces the default (P001-R12).
- [ ] With the app locale `ar_EG`, the Arabic messages show (P001-R13).
- [ ] With automatic saving, changing a password adds one row holding the replaced hash; the current hash is not in the table (P001-R14, P001-R15, P001-R17).
- [ ] With saving left to the app, a password change adds no row until the app calls the bridge (P001-R15).
- [ ] The history table in use with no saving choice made is a configuration error (P001-R16).
- [ ] A rehash of the same password at login adds no row (P001-R18).
- [ ] With a history limit of 5, a sixth password change leaves 4 rows for that user, the oldest deleted (P001-R19).
- [ ] Deleting a user leaves no rows for that user (P001-R20).
- [ ] The README has the note on history after install (P001-R21).
- [ ] With the route off, a request to it gets 404; once the config turns it on, a guest can call it (P001-R22, P001-R23).
- [ ] Words sent in the request fail a matching password with `context_word`; a logged-in user's model words do too (P001-R24).
- [ ] The 31st request from one IP within a minute is refused by default; a changed number in the config applies (P001-R25).
- [ ] The route's answer holds `passed`, each violation's code and params, and its message in the app's locale (P001-R26).
- [ ] The README says the live check is not final (P001-R27).
- [ ] The command prints each diagnostic, loads the blocklists, and warns when the default password rule asks for mixed case, letters, numbers or symbols (P001-R28).
- [ ] With a missing blocklist file, the command exits non-zero; with only warnings and strict NIST mode off, it exits zero (P001-R29).
- [ ] The README has the starter-kit step (P001-R30).

## TDRs

- Core TDR-001: framework-free core, framework bridges as separate packages (in force) (S4).
- Core TDR-009: the public API frozen by 1.0.0 (in force) (S13).
- Needs TDR: how automatic history saving tells a real password change from a rehash of the same password (P001-Q4, P001-Q19). Owner: CompertMe (S20).

## Open questions

### P001-Q1: Where does the bridge live, and what is its Composer name?

- **A.** A folder next to the core, `packages/laravel-password-policy`, Composer name `compertme/laravel-password-policy` **(Recommended)**
- **B.** `packages/password-policy-laravel`, Composer name `compertme/password-policy-laravel`

**Recommendation:** A. The name the planning brief proposed.

**Answer:** A (agent's recommendation, accepted), decided by CompertMe on 2026-12-05.

### P001-Q2: What goes in the first release besides the rule, config, provider, translations and hash verifier?

- **A.** A history table
- **B.** A ready route that calls `checkQuick()` while the user types, with a rate limit
- **C.** An Artisan check command, such as `password-policy:check`, that prints `diagnostics()` and runs `warmUp()`
- **D.** None of them

**Answer:** A, B and C (stated), decided by CompertMe on 2026-12-05.

### P001-Q3: Where does the rule get the user's words and history hashes?

- **A.** From the user, with attribute names in config **(Recommended)**
- **B.** The app passes them

**Recommendation:** A. Less code in each app.

**Answer:** Stated in the developer's words, decided by CompertMe on 2026-12-05: the developer passes the words and hashes to the rule on every validation, and this is required; the rule never reads column names from config or guesses them, since column names differ between apps. Running without user data must be said explicitly; forgetting it is an error, never a silent skip. The package offers helpers: an optional method on the user model for the words, and a method returning the current hash plus the history table, newest first. The README says history starts short on install.

### P001-Q4: When is a hash saved to the history table?

- **A.** On any password change, automatically **(Recommended)**
- **B.** When the app calls the bridge

**Recommendation:** A. No step for the app to forget.

**Answer:** Both, the developer chooses (stated), decided by CompertMe on 2026-12-05.

### P001-Q5: How many hashes are kept per user, and what happens when the user is deleted?

- **A.** Four, deleted with the user
- **B.** The config's history limit minus one, oldest deleted, deleted with the user
- **C.** All, never deleted

**Answer:** B (stated), decided by CompertMe on 2026-12-05.

### P001-Q6: Who can call the live-check route?

- **A.** Anyone, guests included, rate-limited per IP
- **B.** Logged-in users only, rate-limited per user
- **C.** The app chooses through middleware in the config

**Answer:** A (stated), decided by CompertMe on 2026-12-05.

### P001-Q7: Which Laravel versions?

- **A.** 12 and 13 **(Recommended)**
- **B.** 13 only

**Recommendation:** A. PHP 8.2 like the core; Laravel 12 gets security fixes until 2027-02-24 (S14).

**Answer:** A (agent's recommendation, accepted), decided by CompertMe on 2026-12-05.

### P001-Q8: What is the live check's rate limit per IP?

- **A.** 30 a minute, from the config
- **B.** 60 a minute, from the config
- **C.** No default; the app must set it

**Answer:** 30 a minute by default, changeable in the config (stated), decided by CompertMe on 2026-12-05.

### P001-Q9: The starter kits' default password rule asks for composition rules, and the bridge can't replace it from there. What does the bridge do?

- **A.** Steps in the README: replace `Password::default()` with the bridge's rule in `passwordRules()`, with no automatic edit to the app's files **(Recommended)**
- **B.** An install command edits the starter kit's files after asking
- **C.** The README steps of A, and the check command warns when `Password::defaults()` has composition rules

**Recommendation:** A. No edits to the app's files.

**Answer:** C (stated), decided by CompertMe on 2026-12-05.

### P001-Q10: Which languages do the messages come in?

- **A.** English and Arabic **(Recommended)**
- **B.** English only

**Recommendation:** A. The core ships both (S10).

**Answer:** A (agent's recommendation, accepted), decided by CompertMe on 2026-12-05.

### P001-Q11: Does the config file also hold the blocklist and the breach check?

- **A.** Yes: blocklist files, the pattern blocklist on or off, the breach check on or off with an outage choice that has no default, over Laravel's HTTP client **(Recommended)**
- **B.** No: the app adds them in code

**Recommendation:** A. The core refuses to check without screening (S9).

**Answer:** A (agent's recommendation, accepted), decided by CompertMe on 2026-12-05.

### P001-Q12: What does the hash verifier do with a history hash Laravel's hasher refuses, such as one made with another algorithm?

- **A.** Counts it as no match and goes on **(Recommended)**
- **B.** Lets the error through

**Recommendation:** A. The core's own verifier returns no match for an unknown hash (S15).

**Answer:** A (agent's recommendation, accepted), decided by CompertMe on 2026-12-05.

### P001-Q13: Is pre-hashing before bcrypt on from install, or turned on by the developer?

- **A.** Turned on by the developer **(Recommended)**
- **B.** On from install

**Recommendation:** A. It changes every hash.

**Answer:** A (agent's recommendation, accepted), decided by CompertMe on 2026-12-05. → P001-Q14

### P001-Q14: Does the bridge change how the app hashes, stores or logs in?

- **A.** No: the bridge only validates passwords

**Answer:** A (stated), decided by CompertMe on 2026-12-05 (S7). Replaces P001-Q13.

### P001-Q15: How is the core P001 item "Needs TDR: pre-hashing before bcrypt, in the Laravel bridge" recorded as no longer holding?

- **A.** Retired in this PRD; the core is not touched
- **B.** A new core PRD that amends the core P001

**Answer:** A (stated), decided by CompertMe on 2026-12-05.

### P001-Q16: The history table writes hashes, and P001-Q14 says the bridge changes no storage. Does the table stay?

- **A.** It leaves the bridge
- **B.** It stays: its own table, saving chosen by the developer, kept count from the config, deleted with the user

**Answer:** B (stated), decided by CompertMe on 2026-12-05.

### P001-Q17: Do the live-check route and the check command stay in the first release after P001-Q14?

- **A.** Both
- **B.** The command only
- **C.** Neither

**Answer:** A (stated), decided by CompertMe on 2026-12-05.

### P001-Q18: Four answers proposed from existing sources

1. The history table holds previous hashes only: on a change, the replaced hash is saved, since the current one is read from the user (P001-Q3: "the current hash plus the history table, newest first").
2. The rule gives one message per problem, all at once (S7).
3. Messages follow the app's locale, and `ar_EG` falls back to Arabic (S10).
4. The check command exits non-zero when loading the policy throws a configuration error, and otherwise prints the diagnostics and the warning and exits zero (S16).

**Answer:** All four (agent's recommendation, accepted in a list), decided by CompertMe on 2026-12-05.

### P001-Q19: When Laravel rehashes the same password at login, does automatic saving add a history row?

- **A.** No: a row is added only when the password itself changes **(Recommended)**
- **B.** Yes

**Recommendation:** A. A rehash would otherwise push older passwords past the limit.

**Answer:** A (agent's recommendation, accepted), decided by CompertMe on 2026-12-05.

### P001-Q20: Where does the live check get a guest's words?

- **A.** From the request, plus the logged-in user's model words when there is one **(Recommended)**
- **B.** No words; the full check on submit covers them

**Recommendation:** A. The rule refuses to run without user data unless told (P001-R8).

**Answer:** A (agent's recommendation, accepted), decided by CompertMe on 2026-12-05.

### P001-Q21: Is the live-check route on from install, or turned on by the developer?

- **A.** Turned on by the developer in the config
- **B.** On from install, the config turns it off

**Answer:** A (stated), decided by CompertMe on 2026-12-05.

### P001-Q22: What does the live check answer?

- **A.** Whether it passed, the codes and params, and the translated messages **(Recommended)**
- **B.** The codes only

**Recommendation:** A. The frontend needs no copy of the translations.

**Answer:** A (agent's recommendation, accepted), decided by CompertMe on 2026-12-05.

### P001-Q23: Which history saving applies when the developer chooses none?

- **A.** Automatic
- **B.** Only when the app calls the bridge
- **C.** None: using the table without choosing is a configuration error

**Answer:** C (stated), decided by CompertMe on 2026-12-05.

### P001-Q24: Four more answers proposed from existing sources

1. The app can publish the config file and the translations and change them (Laravel package convention).
2. Turning the breach check on in the config without an allow or reject choice is a configuration error, as the core can't build a policy without that choice (core P001-R19).
3. The bridge's README says passing the live check is not final, as the core's README does (S12).
4. While the route is off in the config, it is not registered at all (404).

**Answer:** All four (agent's recommendation, accepted in a list), decided by CompertMe on 2026-12-05.

### P001-Q25: Is the hash verifier over Laravel's hasher on from install, or chosen by the developer?

- **A.** Chosen by the developer: the default is the core's own verifier, and the config can switch to Laravel's hasher
- **B.** On from install: the default is Laravel's hasher, and the config can switch back to the core's verifier

**Answer:** A (stated), decided by CompertMe on 2026-12-05.

## Sources

- S1: Core `README.md:17-19` (commit be9af41): "It does not demand "one uppercase, one digit, one symbol": NIST asks verifiers not to"; "The package only answers *"is this password acceptable, and if not, why?"*. Hashing, storage and history stay in your app."
- S2: Core `docs/prd/P001-password-policy.md:18` (commit be9af41): "It follows NIST SP 800-63B rev 4 (S26), leaves hashing, storing passwords and keeping the history list to the app (S24), and needs no framework"
- S3: Core `docs/prd/P001-password-policy.md:218-223` (commit be9af41): core P001-Q3 "Where does Laravel support live?", answer "B" (a separate package that requires this one).
- S4: Core `docs/tdr/TDR-001-framework-free-core.md:28` (commit be9af41): "Code that needs a framework lives in a bridge package, never in the core"
- S5: Core `README.md:84-95, 539-543` (commit be9af41): the app builds `UserContext` with `words` and `hashes`; "Hashing and storing passwords, and keeping the history list" stay in the app.
- S6: `laravel/react-starter-kit` `app/Providers/AppServiceProvider.php:40-47`, read 2026-12-05: `Password::defaults(fn (): ?Password => app()->isProduction() ? Password::min(12)->mixedCase()->letters()->numbers()->symbols()->uncompromised() : null)`; `app/Concerns/PasswordValidationRules.php:15-28`: `passwordRules()` uses `Password::default()`.
- S7: Decision from CompertMe, 2026-12-05: "the package and the Laravel bridge only validate passwords; they never change how an app hashes, stores or logs in"; "The bridge only wires validation into Laravel: the validation rule, the config, the translations, and optionally a HashVerifier over Laravel's Hash for the history check, which reads hashes and never writes them."
- S8: Core `README.md:442-469` (commit be9af41): `PasswordPolicy::fromArray([...])`; "An unknown key or a wrong type throws `InvalidConfiguration` naming the key"
- S9: Core `README.md:65, 218-221` (commit be9af41): "Until the policy has a blocklist or a breach check, `check()` throws `InvalidConfiguration`"; "your choice decides, and you must make it"
- S10: Core `README.md:390-402, 471-485` (commit be9af41): messages in English and Arabic, "Regional locales fall back to their language"; the 11 violation codes.
- S11: Core `README.md:494` (commit be9af41): `{"passed":false,"violations":[{"code":"too_short","params":{"min":15}}]}`
- S12: Core `README.md:257-258` (commit be9af41): "Passing `checkQuick()` is not final. Call `check()` when the form is submitted."
- S13: Core `docs/tdr/TDR-009-public-api.md:18` (commit be9af41): "The public API is the list under Rules; everything else, and every type marked `@internal`, may change in any release."
- S14: Laravel support policy, https://laravel.com/docs/13.x/releases, read 2026-12-05: Laravel 12 security fixes until 2027-02-24; Laravel 13 requires PHP 8.3.
- S15: Core `src/HashVerifiers/NativeHashVerifier.php:13-14` (commit be9af41): "Any other hash never matches."
- S16: Core `docs/prd/P001-password-policy.md:35` (commit be9af41): P001-R30, strict NIST mode "makes the readiness check fail on any diagnostic"
- S17: Core `README.md:414` (commit be9af41): "Already using your framework's translator? Skip this class and translate `$result->codes()` yourself."
- S18: Message from CompertMe's side chat, 2026-12-05: "only the current password is known until users change passwords; older ones were never stored anywhere."
- S19: Core `README.md:440` (commit be9af41): "`warmUp()` does that and also loads every blocklist, so call it once at boot."
- S20: Core `docs/prd/README.md` Conventions (commit be9af41): "Default owner of "Needs TDR" items | CompertMe"

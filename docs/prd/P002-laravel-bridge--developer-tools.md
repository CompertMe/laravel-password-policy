# P002 Laravel bridge: developer tools

| Field | Value |
| --- | --- |
| ID | P002 |
| Status | Accepted |
| Area | The live check, the check and install commands, and the AI-agent guidelines |
| Created | 2026-12-06 |
| Related | P001 (validation and history), which this PRD builds on; the live check and check command rules come from P001 as it stood on 2026-12-05 (P001-R22 to P001-R29) (P001-Q32). Amended by P003 (R12, R21). Amended by P006 (R4) |
| Approved by | CompertMe, 2026-12-06 |

## Context

P001 gives a Laravel app the bridge's validation rule, config, translations and history table (P001). Setting them up means choices: the breach check's outage choice, which the core won't make for the app (P001-R5, S8), how history hashes were hashed, which the core defaults to `unknown` at up to three verifications per hash (S11, S12), and how many passwords history keeps (P001-R19). Laravel's React starter kit sets a default password rule that asks for composition rules in production (S4), which NIST asks verifiers not to demand (S9). The core's quick check can run while the user types, and passing it is not final (S1). Laravel Boost copies AI-agent guidelines and skills from an app's direct dependencies into the app's agent files (S5, S6).

## Decision

The bridge ships four developer tools on top of P001: a live-check route, a check command, an install command that asks the setup questions with choices only, and AI-agent guidelines with one skill for Laravel Boost (P001-Q2, P001-Q17, P002-Q1, P002-Q6). None of them changes how the app hashes, stores or checks passwords at login (P001-R1).

## Rules

**Scope**

- **P002-R1** The install command writes only the bridge's published config and its history migration; it never edits other app files, `CLAUDE.md` or `AGENTS.md` (P001-Q9, P002-Q6).

**Live check**

- **P002-R2** A route runs the core's quick check while the user types; it is off until the config turns it on, and while off the route does not exist (P001-Q2, P001-Q21, P001-Q24).
- **P002-R3** Anyone can call the route, guests included (P001-Q6).
- **P002-R4** The route takes the user's words from the request; for a logged-in user, the words from the user model method (P001-R9) are added (P001-Q20).
- **P002-R5** The route is rate-limited per IP address, 30 requests a minute by default, and the app can change the number in the config (P001-Q6, P001-Q8).
- **P002-R6** The route answers whether the password passed, and each problem's code and params as in the core's JSON, with its message in the app's locale (P001-Q22, S2).
- **P002-R7** The README says passing the live check is not final, and the full check runs when the form is submitted (S1, P001-Q24).

**Check command**

- **P002-R8** `password-policy:check` prints the policy's diagnostics, loads every blocklist, and warns when Laravel's default password rule asks for composition rules; when that rule is empty in the current environment, as the starter kit's is outside production, it prints a line saying composition rules are checked only where the app runs in production (P001-Q2, P001-Q9, S3, S4, P002-Q13, P002-Q18).
- **P002-R9** The check command ends with a non-zero exit code when loading the policy throws a configuration error, and with zero otherwise (P001-Q18).

**Install command**

- **P002-R10** `password-policy:install` asks the setup questions with Laravel Prompts, every question a choice, never free text, then publishes the config and, when chosen, the migration, all at the end; stopped before the end, by "I don't know" or the user, it writes nothing and exits non-zero (P002-Q1, P002-Q13, P002-Q18).
- **P002-R11** When the config is already published, the command asks before writing over it; on no, it stops and changes nothing (P002-Q12).
- **P002-R12** It asks whether to turn on the breach check, default yes; on yes, it asks allow or reject for an outage, with no default (P002-Q14, P001-R5).
- **P002-R13** It asks for the hash algorithm only when `hashing.driver` is not `bcrypt`, `argon` or `argon2id`: bcrypt, argon2id or argon, or "I don't know", which stops the command and says to set `hash_algorithm` in the config later; the answer is written to `hash_algorithm` (P002-Q2, P001-R32).
- **P002-R14** It asks how history hashes were hashed: typed (the default), NFC, or unknown, written to `hashed_form` (P002-Q4, S11).
- **P002-R15** It asks whether to use the history table, default yes; on yes it publishes the migration, and on no it turns `history` off in the config (P002-Q5, P002-Q18).
- **P002-R16** With the history table on, it asks how many passwords are checked, the current one included: 5 (the default), 3 or 10, written to the history limit (P002-Q5, P001-R19).
- **P002-R17** It asks whether to turn on the live check, default no; on yes, it asks the rate limit per IP: 15, 30 (the default) or 60 a minute (P002-Q15, P002-Q16).
- **P002-R18** It offers the app's name (`app.name`) and its domain (the host of `app.url`, without a leading `www.`) as app words, default yes; they are written to the core's `context_words`, which every check adds to the user's words, by the rule and the live check (P002-Q10, P002-Q13, P002-Q17, P002-Q18, S10).
- **P002-R19** It doesn't ask about blocklist files, the settings stricter than NIST, the minimum length or a second factor; those stay in the config, and the minimum stays 15 (P002-Q3, P002-Q9, P002-Q11).
- **P002-R20** At the end it prints the line that saves history next to a password change when the history table is on (P001-R15), and runs the check command and shows its result, which holds the composition warning (P002-R8); it prints no composition warning of its own (P002-Q5, P002-Q13, P002-Q18).
- **P002-R21** With `--no-interaction`, every question takes its default, and the breach check stays off, since its outage choice has no default; with a custom hash driver it stops as "I don't know" does, and with the config already published it stops and changes nothing (P002-Q13, P002-Q18).
- **P002-R22** The install command doesn't publish the translations (P002-Q13).
- **P002-R23** When Laravel Boost isn't installed, the install command prints one line on how to install it to get the bridge's AI-agent guidelines (P002-Q6, P002-Q13).

**AI-agent guidelines**

- **P002-R24** The bridge ships `resources/boost/guidelines/core.blade.php` for Laravel Boost, holding these ten rules, in English (P002-Q6, P002-Q7, S5):
  1. Every code path that changes a password saves the outgoing hash through the bridge first, query-builder and bulk updates included; never add a model observer to save it.
  2. Use the bridge's rule wherever a password is set; never on login or current-password fields; never with `Password::defaults()` or `mixedCase()`, `letters()`, `numbers()`, `symbols()`.
  3. Don't change the hash driver, add pre-hashing, or normalize passwords because of the bridge; set `hashed_form` to how the app already hashes, `unknown` if history holds both forms.
  4. Don't add password checks to login unless asked; if asked, use `checkLoginInput()` with legacy ceilings.
  5. Pass the user's words and hashes through the bridge's helpers; at sign-up, pass the form's name and email as words.
  6. Keep the 15-character minimum; if a test or seeder password is rejected, change the test value, never the policy.
  7. Never remove screening or catch `InvalidConfiguration` to silence an error; fix the config, then run `password-policy:check`.
  8. Never choose `allow` or `reject` for a breach-service outage yourself; ask.
  9. Branch on the violation `code`, never on message text; change messages by publishing the translations, English and Arabic together; never edit vendor files.
  10. Use the bridge's live-check route, don't build your own; a live pass is not final, the rule runs again on submit.
- **P002-R25** The bridge ships one skill, `resources/boost/skills/password-policy-extending/SKILL.md`, named `password-policy-extending`, with the description "Use when adding a custom password rule or a custom blocklist, or changing password-policy settings, in an app that uses compertme/laravel-password-policy." It covers: a custom rule implements `Rule`, returns its own code, and goes in `withRule()` if fast or `withSlowRule()` if slow; `#[\SensitiveParameter]` on the password parameter; custom blocklist entries stored through `blocklistForm()`; no class marked `@internal`; no settings stricter than NIST unless asked (P002-Q8, P002-Q18, S6, S7).

## Examples

| Install question | Asked when | Choices | Default |
| --- | --- | --- | --- |
| Overwrite the config? | the config is already published | yes, no | — (P002-R11) |
| Turn on the breach check? | always | yes, no | yes (P002-R12) |
| Outage: allow or reject? | breach check on | allow, reject | none (P002-R12) |
| Hash algorithm? | `hashing.driver` is a custom driver | bcrypt, argon2id or argon, I don't know | — (P002-R13) |
| How were history hashes hashed? | always | typed, NFC, unknown | typed (P002-R14) |
| Use the history table? | always | yes, no | yes (P002-R15) |
| Passwords checked, current included? | history table on | 3, 5, 10 | 5 (P002-R16) |
| Turn on the live check? | always | yes, no | no (P002-R17) |
| Rate limit per IP a minute? | live check on | 15, 30, 60 | 30 (P002-R17) |
| Add the app's name and domain as app words? | always | yes, no | yes (P002-R18) |

## Not doing

- Editing app files other than the bridge's config and migration, such as a starter kit's password rules or `CLAUDE.md` (P001-Q9, P002-Q6).
- Free-text questions in the install command (P002-Q1).
- Asking about blocklist files, stricter-than-NIST settings, the minimum length or a second factor in the install command (P002-Q3, P002-Q9, P002-Q11).
- Publishing the translations from the install command (P002-Q13).

## Acceptance criteria

- [ ] After the install command runs, only the bridge's config and migration changed in the app (P002-R1).
- [ ] With the route off, a request to it gets 404; once the config turns it on, a guest can call it (P002-R2, P002-R3).
- [ ] Words sent in the request fail a matching password with `context_word`; a logged-in user's model words do too (P002-R4).
- [ ] The 31st request from one IP within a minute is refused by default; a changed number in the config applies (P002-R5).
- [ ] The route's answer holds `passed`, each violation's code and params, and its message in the app's locale (P002-R6).
- [ ] The README says the live check is not final (P002-R7).
- [ ] `password-policy:check` prints each diagnostic, loads the blocklists, and warns when the default password rule asks for mixed case, letters, numbers or symbols; with no default rule in the current environment, it prints the production line (P002-R8).
- [ ] With a missing blocklist file, the check command exits non-zero; with only warnings and strict NIST mode off, it exits zero (P002-R9).
- [ ] `password-policy:install` publishes the config only after the last question, and none of its questions takes typed text; stopped by "I don't know" or the user, it writes nothing and exits non-zero (P002-R10).
- [ ] Run again with the config published, it asks before overwriting; answering no leaves the config unchanged (P002-R11).
- [ ] Turning the breach check on asks allow or reject with nothing preselected, and the answer reaches the config (P002-R12).
- [ ] With `hashing.driver` `bcrypt`, no hash-algorithm question is asked; with a custom driver it is, the answer reaches `hash_algorithm`, and "I don't know" stops the command (P002-R13).
- [ ] The hashed-form answer reaches `hashed_form`, typed by default (P002-R14).
- [ ] Yes to the history table publishes the migration and asks the count, 5 by default; no turns `history` off and skips the count (P002-R15, P002-R16).
- [ ] The live check stays off by default; yes asks the rate limit, 30 by default, and both reach the config (P002-R17).
- [ ] With yes to app words, `context_words` holds the app's name and the host of `app.url` without `www.`, and a password equal to the app's name fails with `context_word` in the rule and the live check (P002-R18).
- [ ] No question asks about blocklist files, stricter settings, the minimum or a second factor; `min_length` stays 15 (P002-R19).
- [ ] The command ends with the save line when history is on and the check command's output, and prints the composition warning only once (P002-R20).
- [ ] With `--no-interaction`, the config holds every default and the breach check off; with a custom driver, or with the config already published, it stops and writes nothing (P002-R21).
- [ ] The install command leaves the translations unpublished (P002-R22).
- [ ] Without Laravel Boost installed, the install command prints the Boost line (P002-R23).
- [ ] The package holds `resources/boost/guidelines/core.blade.php` with the ten rules (P002-R24).
- [ ] The package holds `resources/boost/skills/password-policy-extending/SKILL.md` with that name, that description and the five points (P002-R25).

## TDRs

- Core TDR-009: the public API frozen by 1.0.0; the skill tells agents not to use classes marked `@internal` (in force) (S7).

## Open questions

### P002-Q1: How does the bridge ask the developer setup questions?

- **A.** Questions while Composer installs the package
- **B.** A Laravel install Artisan command, with choices only

**Answer:** B (stated), decided by CompertMe on 2026-12-06 (S13).

### P002-Q2: When does the install command ask for the hash algorithm?

- **A.** Only when `hashing.driver` is a custom driver: bcrypt, argon2id or argon, or "I don't know", which stops the command; the answer goes to `hash_algorithm` **(Recommended)**
- **B.** Always

**Recommendation:** A. A known driver already says how the app hashes (P001-R31).

**Answer:** A (agent's recommendation, accepted), decided by CompertMe on 2026-12-06. Relayed from CompertMe's side chat; confirmed by CompertMe on 2026-12-06.

### P002-Q3: Does the install command ask about a second factor (MFA) to lower the minimum to 8?

- **A.** No: the minimum stays 15, and the developer can still change it in the config
- **B.** Yes

**Answer:** A (stated), decided by CompertMe on 2026-12-06: a user who set 8 characters under a second factor can turn it off, and the bridge can't force a password change then. Relayed from CompertMe's side chat; confirmed by CompertMe on 2026-12-06.

### P002-Q4: Does the install command ask how history hashes were hashed?

- **A.** Yes: typed, NFC or unknown, typed recommended **(Recommended)**
- **B.** No, the core's default (`unknown`) stays

**Recommendation:** A. Laravel hashes the password as typed, and typed needs one verification per hash instead of three; it stays a question because an app that normalizes before hashing would miss reuses with typed (S11).

**Answer:** A (agent's recommendation, accepted), decided by CompertMe on 2026-12-06. Relayed from CompertMe's side chat; confirmed by CompertMe on 2026-12-06.

### P002-Q5: What does the install command ask about history?

- **A.** "Use the history table?", default yes: on yes, publish the migration and print the manual save line; then "How many passwords are checked, current included?": 5 (default), 3 or 10. The verifier isn't asked (P001-R10) **(Recommended)**
- **B.** Nothing; the developer sets history in the config

**Recommendation:** A. 5 is the core's default history limit (S12).

**Answer:** A (agent's recommendation, accepted), decided by CompertMe on 2026-12-06. Relayed from CompertMe's side chat; confirmed by CompertMe on 2026-12-06.

### P002-Q6: How does the bridge give AI agents its rules?

- **A.** Guidelines and a skill for Laravel Boost, in `resources/boost/`; the install command never edits `CLAUDE.md` or `AGENTS.md`, and prints a hint when Boost is missing **(Recommended)**
- **B.** The install command writes the rules into the app's agent files

**Recommendation:** A. Boost installs and refreshes guidelines from direct dependencies (S5), and A keeps P001-Q9's "no edits to the app's files".

**Answer:** A (agent's recommendation, accepted), decided by CompertMe on 2026-12-06. Relayed from CompertMe's side chat; confirmed by CompertMe on 2026-12-06.

### P002-Q7: Which rules go in the guidelines file?

- **A.** The ten rules in P002-R24, after reviews from two other agents

**Answer:** A (stated: "Yes, approved"), decided by CompertMe on 2026-12-06.

### P002-Q8: What is the skill's name and description?

- **A.** `password-policy-extending`, "Use when adding a custom password rule or a custom blocklist, or changing password-policy settings, in an app that uses compertme/laravel-password-policy." **(Recommended)**

**Recommendation:** A. Custom rules are rare, so the skill loads only when needed instead of sitting in every session's guidelines.

**Answer:** A (stated), decided by CompertMe on 2026-12-06.

### P002-Q9: Does the install command ask for a blocklist file's path?

- **A.** No: the developer sets it in the config **(Recommended)**
- **B.** Yes, as a typed path the command checks

**Recommendation:** A. The command keeps to choices, and the pattern blocklist is on already (P001-R4).

**Answer:** A (agent's recommendation, accepted), decided by CompertMe on 2026-12-06.

### P002-Q10: How does the install command get the app words?

- **A.** It proposes the app's name and domain from Laravel's config, and the developer says yes or no **(Recommended)**
- **B.** The developer types them
- **C.** Config only

**Recommendation:** A. Choices only.

**Answer:** A (agent's recommendation, accepted), decided by CompertMe on 2026-12-06.

### P002-Q11: Does the install command ask about the settings stricter than NIST?

- **A.** No, config only **(Recommended)**
- **B.** Yes, one multi-select at the end, all off

**Recommendation:** A. A shorter command.

**Answer:** A (agent's recommendation, accepted), decided by CompertMe on 2026-12-06.

### P002-Q12: What does the install command do when the config is already published?

- **A.** Asks before writing over it; on no, stops with nothing changed **(Recommended)**
- **B.** Refuses to run
- **C.** Writes over it

**Recommendation:** A.

**Answer:** A (agent's recommendation, accepted), decided by CompertMe on 2026-12-06.

### P002-Q13: Six answers proposed

1. The commands are `password-policy:install` and `password-policy:check`.
2. With `--no-interaction`, every question takes its default, and the breach check stays off, since its outage choice has no default.
3. The install command ends by running the check command and showing its result.
4. Without Laravel Boost, the install command prints one line on how to install it to get the guidelines.
5. The install command doesn't publish the translations; the app publishes them to change messages.
6. App words live in a config key and are added to the user's words on every check, by the rule and the live check.

**Answer:** All six (agent's recommendation, accepted in a list), decided by CompertMe on 2026-12-06.

### P002-Q14: What is the default of the install question "Turn on the breach check?"

- **A.** Yes
- **B.** No
- **C.** None

**Answer:** A (stated), decided by CompertMe on 2026-12-06.

### P002-Q15: What is the default of the install question "Turn on the live check?"

- **A.** No
- **B.** Yes

**Answer:** A (stated), decided by CompertMe on 2026-12-06.

### P002-Q16: Which rate limits does the install command offer for the live check?

- **A.** 15, 30 or 60 a minute, 30 by default as in P001-Q8 **(Recommended)**
- **B.** None; 30 stays and the config changes it

**Answer:** A (agent's recommendation, accepted), decided by CompertMe on 2026-12-06.

### P002-Q17: What is the default of the install question on app words?

- **A.** Yes **(Recommended)**
- **B.** No

**Recommendation:** A. A password that is the app's name is refused.

**Answer:** A (agent's recommendation, accepted), decided by CompertMe on 2026-12-06.

### P002-Q18: Seven answers proposed after the review

1. With `--no-interaction`, a custom hash driver stops the command as "I don't know" does, and an already published config stops it with nothing changed.
2. The install command asks every question first and writes the config and the migration at the end; stopped before the end, by "I don't know" or the user, it writes nothing and exits non-zero.
3. The skill covers five points: a custom rule implements `Rule`, returns its own code, and goes in `withRule()` if fast or `withSlowRule()` if slow; `#[\SensitiveParameter]` on the password parameter; custom blocklist entries through `blocklistForm()`; no class marked `@internal`; no settings stricter than NIST unless asked.
4. App words are written to the core's `context_words` (S10), not a new key; the domain is the host of `app.url` without a leading `www.`.
5. No to the history table turns `history` off in the config, since the core has it on by default (S12).
6. When Laravel's default password rule is empty in the current environment, as the starter kit's is outside production (S4), the check command prints a line saying composition rules are checked only where the app runs in production.
7. The install command prints no composition warning of its own; the check command it runs prints it.

**Answer:** All seven (agent's recommendation, accepted in a list), decided by CompertMe on 2026-12-06.

## Sources

- S1: Core `README.md:257-258` (commit be9af41): "Passing `checkQuick()` is not final. Call `check()` when the form is submitted."
- S2: Core `README.md:494` (commit be9af41): `{"passed":false,"violations":[{"code":"too_short","params":{"min":15}}]}`
- S3: Core `README.md:440` (commit be9af41): "`warmUp()` does that and also loads every blocklist, so call it once at boot."
- S4: `laravel/react-starter-kit` `app/Providers/AppServiceProvider.php:40-47`, read 2026-12-05: `Password::defaults(fn (): ?Password => app()->isProduction() ? Password::min(12)->mixedCase()->letters()->numbers()->symbols()->uncompromised() : null)`.
- S5: Laravel Boost `src/Install/ThirdPartyPackage.php`, read 2026-12-06: boost:install and boost:update scan direct dependencies for `resources/boost/guidelines` or `resources/boost/skills`; "Transitive dependencies are excluded so an indirect package cannot inject guidelines."
- S6: Laravel Boost `src/Install/SkillComposer.php`, read 2026-12-06: each subdirectory of a package's `resources/boost/skills` is a skill whose `SKILL.md` frontmatter gives its name and description.
- S7: Core `docs/tdr/TDR-009-public-api.md:18` (commit be9af41): "The public API is the list under Rules; everything else, and every type marked `@internal`, may change in any release."
- S8: Core `README.md:218-221` (commit be9af41): "your choice decides, and you must make it"
- S9: Core `README.md:17` (commit be9af41): "It does not demand "one uppercase, one digit, one symbol": NIST asks verifiers not to"
- S10: Core `README.md:454` (commit be9af41): `'context_words' => ['Acme Widgets'],`
- S11: Core `README.md:120` (commit be9af41): "By default a password with accents costs up to three slow hashes per kept hash (as typed, NFC and NFD), since the policy can't know which form you hashed. Tell it, and it tries one"
- S12: Core `README.md:425-427` (commit be9af41): "`withHistory()` / `withoutHistory()` | on"; "`withHistoryLimit(int)` | 5"; "`withHashedForm(HashedForm)` | `Unknown`"
- S13: Messages from CompertMe, 2026-12-06: "طيب، احنا دلوقتي هنستخدم الجزء بتاع الأمر الـ install بتاع Laravel" (we will use a Laravel install command), after asking for questions "سواء بـ options أو إن هو يكتب كلام؟ قصدي بـ options بس" (with options or typed text? I mean options only).

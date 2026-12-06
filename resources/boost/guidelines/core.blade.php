## compertme/laravel-password-policy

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

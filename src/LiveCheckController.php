<?php

declare(strict_types=1);

namespace CompertMe\LaravelPasswordPolicy;

use CompertMe\PasswordPolicy\Exceptions\InvalidConfiguration;
use CompertMe\PasswordPolicy\UserContext;
use CompertMe\PasswordPolicy\Violation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The live check: the core's quick check while the user types. Passing it
 * is not final; the rule runs the full check on submit.
 *
 * @internal
 */
final class LiveCheckController
{
    /** More than any sign-up form sends; with no cap, thousands of long words exhaust the memory. */
    private const MAX_WORDS = 20;

    /** @throws InvalidConfiguration */
    public function __invoke(Request $request, PolicyFactory $factory): JsonResponse
    {
        $rules = [
            'password' => ['present', 'string'],
            'words' => ['sometimes', 'list', 'max:'.self::MAX_WORDS],
        ];

        // Laravel expands words.* to one rule per word, so only for a list that is short enough.
        // all(), as validate() reads: input() leaves out an uploaded file sent as a word.
        if (is_array($sent = $request->all()['words'] ?? null) && count($sent) <= self::MAX_WORDS) {
            $rules['words.*'] = ['string'];
        }

        $input = $request->validate($rules);
        $words = (array) ($input['words'] ?? []);
        $user = $request->user();

        if ($user instanceof HasPasswordPolicyWords) {
            $words = [...$words, ...$user->passwordPolicyWords()];
        }

        /** @var string $password */
        $password = $input['password'];

        $result = $factory->policy()->checkQuick($password, new UserContext(PasswordPolicyRule::text($words)));

        return new JsonResponse([
            'passed' => $result->passed(),
            'violations' => array_map(fn (Violation $violation) => [
                'code' => $violation->code,
                'params' => (object) $violation->params,
                'message' => ViolationMessage::for($violation),
            ], $result->violations()),
        ]);
    }
}

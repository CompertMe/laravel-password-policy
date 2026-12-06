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
    /** @throws InvalidConfiguration */
    public function __invoke(Request $request, PolicyFactory $factory): JsonResponse
    {
        $input = $request->validate([
            'password' => ['present', 'string'],
            'words' => ['sometimes', 'array'],
            'words.*' => ['string'],
        ]);

        $words = array_values(array_filter((array) ($input['words'] ?? []), is_string(...)));
        $user = $request->user();

        if ($user instanceof HasPasswordPolicyWords) {
            $words = [...$words, ...$user->passwordPolicyWords()];
        }

        /** @var string $password */
        $password = $input['password'];

        $result = $factory->policy()->checkQuick($password, new UserContext($words));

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

<?php

declare(strict_types=1);

namespace CompertMe\LaravelPasswordPolicy;

use GuzzleHttp\Client;
use Illuminate\Support\Facades\Http;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

/**
 * PSR-18 client for the breach check, sent through Laravel's HTTP client
 * handlers so Http::fake() and Http::preventStrayRequests() apply.
 *
 * @internal
 */
final class LaravelHttpClient implements ClientInterface
{
    public function __construct(private readonly int|float $timeout) {}

    public function sendRequest(RequestInterface $request): ResponseInterface
    {
        // A fresh stack per request, so fakes registered after boot still apply.
        $client = new Client([
            'handler' => Http::buildHandlerStack(),
            'timeout' => $this->timeout,
            // Options PendingRequest normally adds; the stack's middleware and fakes read them.
            'laravel_data' => [],
            'on_stats' => static function (): void {},
        ]);

        return $client->sendRequest($request);
    }
}

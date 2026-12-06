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
    /** The global options that only say how to reach the API; headers and credentials stay with the app's own APIs. */
    private const TRANSPORT_OPTIONS = ['proxy', 'verify', 'cert', 'ssl_key', 'force_ip_resolve'];

    public function __construct(private readonly int|float $timeout) {}

    public function sendRequest(RequestInterface $request): ResponseInterface
    {
        // A fresh pending request per call, so fakes registered after boot apply, and so do
        // Http::globalMiddleware() and the transport part of Http::globalOptions().
        $pending = Http::withOptions([]);

        $client = new Client([
            ...array_intersect_key($pending->getOptions(), array_flip(self::TRANSPORT_OPTIONS)),
            'handler' => $pending->buildHandlerStack(),
            'timeout' => $this->timeout,
            // Options PendingRequest normally adds; the stack's middleware and fakes read them.
            'laravel_data' => [],
            'on_stats' => static function (): void {},
        ]);

        return $client->sendRequest($request);
    }
}

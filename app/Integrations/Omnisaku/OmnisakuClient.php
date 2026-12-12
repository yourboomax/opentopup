<?php

namespace App\Integrations\Omnisaku;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Thin HTTP client for the Omnisaku reseller API
 * (https://omnisaku.com/dokumentasi-api). One key covers catalog, nickname
 * checks and orders. The key never leaves the server.
 */
class OmnisakuClient
{
    public function __construct(
        private string $baseUrl,
        private ?string $apiKey,
        private int $timeout = 30,
    ) {}

    public static function fromConfig(): self
    {
        $config = config('fulfillment.providers.omnisaku');

        return new self(
            rtrim((string) $config['base_url'], '/'),
            $config['api_key'] ?? null,
            (int) config('fulfillment.timeout', 30),
        );
    }

    public function configured(): bool
    {
        return filled($this->apiKey);
    }

    /**
     * One page of packages. The catalog holds tens of thousands of rows, so
     * callers page through it with per_page=1000.
     */
    public function products(string $type, int $page = 1, int $perPage = 1000): Response
    {
        return $this->request()->get('/products', ['type' => $type, 'page' => $page, 'per_page' => $perPage]);
    }

    /**
     * @param  array{variant_id: int|string, target: string, target_zone?: string|null}  $payload
     */
    public function nickname(array $payload): Response
    {
        return $this->request()->post('/nickname', array_filter($payload, fn ($value) => $value !== null && $value !== ''));
    }

    /**
     * Safe to repeat with the same reference, Omnisaku returns the existing
     * order instead of charging twice.
     *
     * @param  array<string, mixed>  $payload
     */
    public function createOrder(array $payload): Response
    {
        return $this->request()->post('/orders', array_filter($payload, fn ($value) => $value !== null && $value !== ''));
    }

    public function order(string $reference): Response
    {
        return $this->request()->get('/orders/'.rawurlencode($reference));
    }

    private function request(): PendingRequest
    {
        return Http::baseUrl($this->baseUrl)
            ->withToken((string) $this->apiKey)
            ->acceptJson()
            ->asJson()
            ->timeout($this->timeout);
    }
}

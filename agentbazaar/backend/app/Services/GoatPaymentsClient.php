<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Thin HTTP client for payments-service (Node + @goatnetwork/agentkit).
 *
 * The service itself has a DEMO_MOCK mode, but this client is also gated by
 * services.goat_payments.mode so the Laravel app can keep using its existing
 * in-DB simulated ledger (MarketplaceController) without running the Node
 * service at all during early development.
 */
class GoatPaymentsClient
{
    public function isLive(): bool
    {
        return config('services.goat_payments.mode') === 'live';
    }

    /**
     * Settle a marketplace transaction as a real on-chain token transfer.
     *
     * @return array{reference: string, status: string, mocked: bool, txHash: string}
     */
    public function settle(string $reference, string $toAddress, string $amountBaseUnits): array
    {
        $payload = [
            'reference' => $reference,
            'toAddress' => $toAddress,
            'amount' => $amountBaseUnits,
        ];

        // Omit the key entirely when unset (env('...') is "" here, not null, so an
        // explicit blank check is needed) rather than sending "", which fails
        // payments-service's 0x-address validation.
        if ($usdc = config('services.goat_payments.usdc_address')) {
            $payload['tokenAddress'] = $usdc;
        }

        return $this->post('/payments/settle', $payload);
    }

    /**
     * @return array{address: string, balance: string, mocked: bool}
     */
    public function balance(string $address): array
    {
        return $this->get('/payments/balance', ['address' => $address]);
    }

    /**
     * Register an agent's real ERC-8004 on-chain identity.
     *
     * @return array{slug: string, status: string, mocked: bool, txHash: string}
     */
    public function registerIdentity(string $slug, string $agentURI): array
    {
        return $this->post('/identity/register', [
            'slug' => $slug,
            'agentURI' => $agentURI,
        ]);
    }

    /**
     * @return array{status: string, mocked: bool, txHash: string}
     */
    public function giveFeedback(string $agentId, float $value, array $extra = []): array
    {
        return $this->post('/identity/feedback', array_merge([
            'agentId' => $agentId,
            'value' => $value,
        ], $extra));
    }

    private function post(string $path, array $payload): array
    {
        try {
            $response = $this->client()->post($this->url($path), $payload);
        } catch (ConnectionException $e) {
            throw new RuntimeException("Could not reach payments-service at {$this->url($path)}: {$e->getMessage()}", previous: $e);
        }

        try {
            $response->throw();
        } catch (RequestException $e) {
            throw new RuntimeException("payments-service returned an error for {$path}: {$response->body()}", previous: $e);
        }

        return $response->json();
    }

    private function get(string $path, array $query): array
    {
        try {
            $response = $this->client()->get($this->url($path), $query);
        } catch (ConnectionException $e) {
            throw new RuntimeException("Could not reach payments-service at {$this->url($path)}: {$e->getMessage()}", previous: $e);
        }

        try {
            $response->throw();
        } catch (RequestException $e) {
            throw new RuntimeException("payments-service returned an error for {$path}: {$response->body()}", previous: $e);
        }

        return $response->json();
    }

    private function client()
    {
        $http = Http::timeout(15);

        if ($token = config('services.goat_payments.token')) {
            $http = $http->withToken($token);
        }

        return $http;
    }

    private function url(string $path): string
    {
        return rtrim((string) config('services.goat_payments.url'), '/').$path;
    }
}

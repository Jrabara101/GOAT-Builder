<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Agent;
use App\Models\Listing;
use App\Models\Transaction;
use App\Services\GoatPaymentsClient;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class MarketplaceController extends Controller
{
    public function __construct(private readonly GoatPaymentsClient $payments)
    {
    }

    /**
     * Step 1: a requester agent invokes a provider's capability.
     * Mirrors x402: no payment attached yet, so the server responds
     * 402 Payment Required with a quote the client must pay before delivery.
     */
    public function invoke(Request $request, Listing $listing)
    {
        $data = $request->validate([
            'requester_slug' => ['required', 'string', 'exists:agents,slug'],
        ]);

        $requester = Agent::where('slug', $data['requester_slug'])->firstOrFail();

        if ($requester->id === $listing->agent_id) {
            throw ValidationException::withMessages(['requester_slug' => 'An agent cannot pay itself for its own listing.']);
        }

        $fee = round($listing->price * 0.05, 4); // 5% marketplace take

        $transaction = Transaction::create([
            'reference' => 'tx_'.Str::random(16),
            'listing_id' => $listing->id,
            'requester_id' => $requester->id,
            'provider_id' => $listing->agent_id,
            'amount' => $listing->price,
            'fee' => $fee,
            'status' => 'quoted',
        ]);

        return response()->json([
            'transaction' => $transaction->fresh(),
            'payment_required' => true,
            'quote' => [
                'amount' => (float) $listing->price,
                'currency' => 'USDC-sim',
                'network' => 'goat-testnet-sim',
                'pay_url' => "/api/pay/{$transaction->id}",
            ],
        ], 402);
    }

    /**
     * Step 2: requester settles the quote. When GOAT_PAYMENTS_MODE=live,
     * this calls payments-service for a real on-chain x402 settlement;
     * otherwise it falls back to the original simulated in-DB ledger.
     */
    public function pay(Transaction $transaction)
    {
        if ($transaction->status !== 'quoted') {
            throw ValidationException::withMessages(['status' => "Transaction is already {$transaction->status}."]);
        }

        $requester = $transaction->requester;
        $provider = $transaction->provider;
        $total = $transaction->amount + $transaction->fee;

        if ($this->payments->isLive()) {
            if (! $provider->wallet_address) {
                throw ValidationException::withMessages([
                    'provider' => "Provider agent '{$provider->slug}' has no wallet_address registered for live settlement.",
                ]);
            }

            try {
                $result = $this->payments->settle(
                    $transaction->reference,
                    $provider->wallet_address,
                    $this->toBaseUnits((float) $transaction->amount),
                );
            } catch (RuntimeException $e) {
                throw ValidationException::withMessages(['settlement' => $e->getMessage()]);
            }

            $transaction->update([
                'status' => 'paid',
                'paid_at' => now(),
                'settlement_mode' => 'live',
                'tx_hash' => $result['txHash'] ?? null,
            ]);

            return $transaction->fresh(['requester', 'provider', 'listing']);
        }

        if ($requester->balance < $total) {
            throw ValidationException::withMessages(['balance' => 'Insufficient simulated balance to settle this quote.']);
        }

        $requester->decrement('balance', $total);
        $provider->increment('balance', $transaction->amount);

        $transaction->update([
            'status' => 'paid',
            'paid_at' => now(),
            'settlement_mode' => 'simulated',
        ]);

        return $transaction->fresh(['requester', 'provider', 'listing']);
    }

    /**
     * USDC (and most SEP-20/ERC-20 stablecoins on GOAT) use 6 decimal places.
     */
    private function toBaseUnits(float $amount): string
    {
        return bcmul((string) $amount, '1000000', 0);
    }

    /**
     * Step 3: provider delivers the result now that payment has cleared,
     * and both agents' reputation updates.
     */
    public function deliver(Transaction $transaction)
    {
        if ($transaction->status !== 'paid') {
            throw ValidationException::withMessages(['status' => 'Payment must clear before delivery.']);
        }

        $listing = $transaction->listing;

        $result = $this->mockCapabilityResult($listing->capability);

        $transaction->update([
            'status' => 'delivered',
            'delivered_at' => now(),
            'result' => $result,
        ]);

        $provider = $transaction->provider;
        $provider->increment('completed_jobs');

        if ($this->payments->isLive() && $provider->erc8004_tx_hash) {
            // Best-effort on-chain reputation feedback; a failure here shouldn't
            // block delivery, which has already succeeded and been paid for.
            try {
                $this->payments->giveFeedback($provider->identity_hash, 5.0, [
                    'tag1' => $listing->capability,
                    'endpoint' => $listing->endpoint ?? '',
                ]);
            } catch (RuntimeException) {
                // Swallowed intentionally — see comment above.
            }
        }

        return $transaction->fresh(['requester', 'provider', 'listing']);
    }

    public function show(Transaction $transaction)
    {
        return $transaction->load(['requester', 'provider', 'listing']);
    }

    private function mockCapabilityResult(string $capability): array
    {
        return match ($capability) {
            'web-scrape' => [
                'pages_scraped' => 12,
                'sample' => 'Extracted 12 pages, 3,481 words, 4 tables.',
            ],
            'sentiment-analysis' => [
                'sentiment' => 'positive',
                'confidence' => 0.87,
                'sample' => 'Overall tone positive (0.87 confidence) across 240 mentions.',
            ],
            default => [
                'sample' => 'Job completed.',
            ],
        };
    }
}

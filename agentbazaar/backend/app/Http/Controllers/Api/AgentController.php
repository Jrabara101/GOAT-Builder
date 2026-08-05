<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Agent;
use App\Services\GoatPaymentsClient;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class AgentController extends Controller
{
    public function __construct(private readonly GoatPaymentsClient $payments)
    {
    }

    public function index()
    {
        return Agent::withCount('listings')->orderBy('name')->get();
    }

    public function show(string $slug)
    {
        $agent = Agent::where('slug', $slug)->with('listings')->firstOrFail();

        return $agent;
    }

    /**
     * Registers (or re-registers) an agent's real ERC-8004 on-chain identity,
     * replacing the simulated identity_hash as the source of truth for who
     * this agent is on GOAT Network. No-op in simulated mode.
     */
    public function registerIdentity(Request $request, string $slug)
    {
        $agent = Agent::where('slug', $slug)->firstOrFail();

        if (! $this->payments->isLive()) {
            throw ValidationException::withMessages([
                'mode' => 'GOAT_PAYMENTS_MODE is "simulated" — set it to "live" to register a real ERC-8004 identity.',
            ]);
        }

        $data = $request->validate([
            'agentURI' => ['sometimes', 'string', 'url'],
        ]);

        $agentURI = $data['agentURI'] ?? url("/api/agents/{$agent->slug}");

        try {
            $result = $this->payments->registerIdentity($agent->slug, $agentURI);
        } catch (RuntimeException $e) {
            throw ValidationException::withMessages(['registration' => $e->getMessage()]);
        }

        $agent->update([
            'erc8004_tx_hash' => $result['txHash'] ?? null,
        ]);

        return $agent->fresh();
    }
}

# GOAT Network integration

AgentBazaar's marketplace flow (`invoke` → `pay` → `deliver`) can run in two modes:

- **`simulated`** (default) — the original in-DB balance ledger. No external services, no keys, nothing to configure. This is what you get out of the box.
- **`live`** — `pay` settles a real on-chain token transfer via [x402](https://www.goat.network/) on GOAT Network, and agents can register a real [ERC-8004](https://eips.ethereum.org/EIPS/eip-8004) on-chain identity. This is what the [GOAT Builder Program](https://www.goat.network/builder-program) actually wants to see.

Mode is controlled by `GOAT_PAYMENTS_MODE` in `backend/.env` (`simulated` | `live`).

## Architecture

```
frontend (React)  →  backend (Laravel)  →  payments-service (Node)  →  GOAT Network
                      MarketplaceController   @goatnetwork/agentkit       (chain ID 48816 testnet
                      AgentController                                     / 2345 mainnet)
```

`payments-service/` exists because [`@goatnetwork/agentkit`](https://github.com/GOATNetwork/agentkit) is a TypeScript-only SDK — the Laravel backend calls it over a small internal HTTP API (`GoatPaymentsClient`) rather than reimplementing chain logic in PHP.

## What's real vs. mocked right now

| Piece | Status |
|---|---|
| `payments-service` HTTP API shape (routes, validation) | Real, tested |
| `payments-service` → `@goatnetwork/agentkit` wiring (`transferPaymentAction`, `erc8004RegisterAgentAction`, `erc8004GiveFeedbackAction`) | Real code, against the actual published SDK types |
| Actual on-chain settlement | **Not yet exercised** — needs a funded testnet wallet (see runbook below) before any real transaction has been submitted |
| Laravel `simulated` ↔ `live` branching in `MarketplaceController`/`AgentController` | Real, tested against `payments-service` running in its own `DEMO_MOCK=true` mode |

In short: the integration layer is built and its request/response contracts are verified, but nobody has yet paid a real GOAT testnet transaction through it. That's the next milestone, and it needs the manual steps below (funding, keys) that can't be scripted.

## Local dev — zero setup (default)

Nothing to do. `backend/.env` already has `GOAT_PAYMENTS_MODE=simulated`. Run the backend and frontend as before.

## Local dev — live mode against payments-service in DEMO_MOCK

Exercises the full HTTP contract between Laravel and payments-service without touching the real chain:

```bash
cd payments-service
cp .env.example .env    # DEMO_MOCK=true by default — no keys needed
npm install
npm run dev              # listens on :4402
```

```bash
# backend/.env
GOAT_PAYMENTS_MODE=live
GOAT_PAYMENTS_URL=http://127.0.0.1:4402
```

`pay` now calls payments-service, which returns a fake `0xmock...` tx hash instead of a real one. Good for verifying the Laravel↔Node contract and demoing the "live" code path without any funded wallet.

## Going fully live on GOAT testnet — manual runbook

Two steps below are web-only (no CLI) and must be done by hand.

1. **Generate a platform wallet.** This is the marketplace's own signer — it pays out on `pay` and registers identities. Any EVM keypair works:
   ```bash
   node -e "const {Wallet}=require('ethers'); const w=Wallet.createRandom(); console.log('address:', w.address); console.log('privateKey:', w.privateKey);"
   ```
2. **Fund it with testnet BTC** (for gas) — check `docs.goat.network` for the current testnet faucet, or ask in GOAT's Discord/builder channel; the public faucet URL wasn't reliably reachable while writing this doc.
3. **Get testnet USDC (or whichever stablecoin GOAT's testnet uses)** into that wallet, and note the token's contract address — this becomes `GOAT_USDC_ADDRESS`.
4. **Fill in `payments-service/.env`:**
   ```
   GOAT_NETWORK=goat-testnet
   DEMO_MOCK=false
   GOAT_PRIVATE_KEY=0x...           # from step 1
   GOAT_USDC_ADDRESS=0x...          # from step 3
   PAYMENTS_SERVICE_TOKEN=<random>  # shared secret, also set in backend/.env
   ```
5. **Fill in `backend/.env`:**
   ```
   GOAT_PAYMENTS_MODE=live
   GOAT_PAYMENTS_TOKEN=<same random secret as above>
   GOAT_USDC_ADDRESS=0x...          # same as payments-service
   ```
6. Set a real `wallet_address` on at least one seeded provider agent (`Agent::where('slug', 'scrapehound')->update(['wallet_address' => '0x...'])`) — `pay` refuses to settle to a provider with no wallet on file.
7. Register that agent's ERC-8004 identity: `POST /api/agents/scrapehound/register-identity`.
8. Run the marketplace flow (`invoke` → `pay` → `deliver`) through the frontend or curl. `pay` will now submit a real signed transfer and `tx_hash` on the transaction will be a real GOAT testnet tx.

## Known gaps (tracked, not yet done)

- The two faucet/RPC-confirmation steps above are manual because the doc site (`docs.goat.network`) mostly 404'd when researched; confirm current faucet/RPC URLs directly before funding.
- No integration test exercises the real chain yet — only the mocked HTTP contract.
- `payments-service` isn't deployed anywhere; it currently only runs locally alongside the Laravel dev server.
- Agent registration UI (a form to add new agents with their own wallet) doesn't exist yet — new agents/wallets are still set via `php artisan tinker` or a seeder.

import { Router } from "express";
import { z } from "zod";
import { transferPaymentAction } from "@goatnetwork/agentkit/plugins";
import { WalletProviderPayerAdapter } from "@goatnetwork/agentkit/core";
import { getWallet } from "../lib/wallet.js";
import { buildContext } from "../lib/context.js";
import { config } from "../lib/config.js";

export const paymentsRouter = Router();

const settleSchema = z.object({
  // AgentBazaar transaction reference (e.g. "tx_abc123"), echoed back for correlation.
  reference: z.string().min(1),
  toAddress: z.string().regex(/^0x[a-fA-F0-9]{40}$/, "toAddress must be a 0x EVM address"),
  amount: z.string().min(1), // base units, as a decimal string (e.g. USDC has 6 decimals)
  // .nullish() (not just .optional()): PHP/Laravel JSON-encodes an unset
  // config value as `null` rather than omitting the key, so both must resolve
  // to "use the server default" instead of failing validation.
  tokenAddress: z.string().regex(/^0x[a-fA-F0-9]{40}$/).nullish(),
});

/**
 * Settles a marketplace transaction as a real on-chain token transfer.
 * This is the live counterpart to MarketplaceController::pay() in Laravel —
 * called once a listing has been invoked and a quote accepted.
 */
paymentsRouter.post("/settle", async (req, res) => {
  const parsed = settleSchema.safeParse(req.body);
  if (!parsed.success) {
    res.status(400).json({ error: "invalid_input", details: parsed.error.flatten() });
    return;
  }

  const { reference, toAddress, amount, tokenAddress } = parsed.data;

  if (config.demoMock) {
    res.json({
      reference,
      status: "settled",
      mocked: true,
      txHash: `0xmock${Date.now().toString(16)}`,
    });
    return;
  }

  const resolvedToken = tokenAddress ?? config.usdcAddress;

  if (!resolvedToken) {
    res.status(400).json({
      error: "missing_token_address",
      details: "Pass tokenAddress explicitly, or set GOAT_USDC_ADDRESS in the service env.",
    });
    return;
  }

  try {
    const wallet = getWallet();
    const payer = new WalletProviderPayerAdapter(wallet);
    const action = transferPaymentAction(payer);

    const output = await action.execute(buildContext(), {
      tokenAddress: resolvedToken,
      to: toAddress,
      amount,
    });

    res.json({
      reference,
      status: "settled",
      mocked: false,
      txHash: output.txHash,
    });
  } catch (error) {
    res.status(502).json({
      error: "settlement_failed",
      details: error instanceof Error ? error.message : String(error),
    });
  }
});

const balanceSchema = z.object({
  address: z.string().regex(/^0x[a-fA-F0-9]{40}$/),
  tokenAddress: z.string().regex(/^0x[a-fA-F0-9]{40}$/).optional(),
});

paymentsRouter.get("/balance", async (req, res) => {
  const parsed = balanceSchema.safeParse(req.query);
  if (!parsed.success) {
    res.status(400).json({ error: "invalid_input", details: parsed.error.flatten() });
    return;
  }

  const { address, tokenAddress } = parsed.data;
  const resolvedToken = tokenAddress ?? config.usdcAddress;

  if (config.demoMock) {
    res.json({ address, balance: "0", mocked: true });
    return;
  }

  try {
    const wallet = getWallet();
    const balance = resolvedToken
      ? await wallet.getErc20Balance(resolvedToken, address)
      : await wallet.getBalance(address);

    res.json({ address, balance, mocked: false });
  } catch (error) {
    res.status(502).json({
      error: "balance_lookup_failed",
      details: error instanceof Error ? error.message : String(error),
    });
  }
});

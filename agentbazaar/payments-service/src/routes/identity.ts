import { Router } from "express";
import { z } from "zod";
import {
  erc8004RegisterAgentAction,
  erc8004GetReputationAction,
  erc8004GiveFeedbackAction,
} from "@goatnetwork/agentkit/plugins";
import { getWallet } from "../lib/wallet.js";
import { buildContext } from "../lib/context.js";
import { config } from "../lib/config.js";

export const identityRouter = Router();

const registerSchema = z.object({
  // AgentBazaar agent slug, echoed back for correlation.
  slug: z.string().min(1),
  // Metadata URI describing the agent (e.g. a JSON document listing its capabilities).
  agentURI: z.string().url(),
});

/**
 * Registers an Agent's real ERC-8004 on-chain identity. Replaces the fake
 * `identity_hash` value previously generated in the Laravel seeder/factory.
 */
identityRouter.post("/register", async (req, res) => {
  const parsed = registerSchema.safeParse(req.body);
  if (!parsed.success) {
    res.status(400).json({ error: "invalid_input", details: parsed.error.flatten() });
    return;
  }

  const { slug, agentURI } = parsed.data;

  if (config.demoMock) {
    res.json({
      slug,
      status: "registered",
      mocked: true,
      txHash: `0xmock${Date.now().toString(16)}`,
    });
    return;
  }

  try {
    const wallet = getWallet();
    const action = erc8004RegisterAgentAction(wallet);
    const output = await action.execute(buildContext(), { agentURI });

    res.json({
      slug,
      status: "registered",
      mocked: false,
      txHash: output.txHash,
    });
  } catch (error) {
    res.status(502).json({
      error: "registration_failed",
      details: error instanceof Error ? error.message : String(error),
    });
  }
});

const reputationSchema = z.object({
  agentId: z.string().min(1),
  clientAddresses: z.array(z.string()).default([]),
  tag1: z.string().default(""),
  tag2: z.string().default(""),
});

identityRouter.get("/reputation", async (req, res) => {
  const parsed = reputationSchema.safeParse(req.query);
  if (!parsed.success) {
    res.status(400).json({ error: "invalid_input", details: parsed.error.flatten() });
    return;
  }

  if (config.demoMock) {
    res.json({ agentId: parsed.data.agentId, count: "0", summaryValue: "0", mocked: true });
    return;
  }

  try {
    const wallet = getWallet();
    const action = erc8004GetReputationAction(wallet);
    const output = await action.execute(buildContext(), parsed.data);
    res.json({ ...output, mocked: false });
  } catch (error) {
    res.status(502).json({
      error: "reputation_lookup_failed",
      details: error instanceof Error ? error.message : String(error),
    });
  }
});

const feedbackSchema = z.object({
  agentId: z.string().min(1),
  value: z.number(),
  valueDecimals: z.number().default(0),
  tag1: z.string().default(""),
  tag2: z.string().default(""),
  endpoint: z.string().default(""),
  feedbackURI: z.string().default(""),
  feedbackHash: z.string().default(""),
});

/**
 * Records completed-job reputation feedback on-chain. Called after a
 * successful deliver() step, mirroring the completed_jobs/rating increments
 * MarketplaceController::deliver() currently does only in the local DB.
 */
identityRouter.post("/feedback", async (req, res) => {
  const parsed = feedbackSchema.safeParse(req.body);
  if (!parsed.success) {
    res.status(400).json({ error: "invalid_input", details: parsed.error.flatten() });
    return;
  }

  if (config.demoMock) {
    res.json({ status: "recorded", mocked: true, txHash: `0xmock${Date.now().toString(16)}` });
    return;
  }

  try {
    const wallet = getWallet();
    const action = erc8004GiveFeedbackAction(wallet);
    const output = await action.execute(buildContext(), parsed.data);
    res.json({ status: "recorded", mocked: false, txHash: output.txHash });
  } catch (error) {
    res.status(502).json({
      error: "feedback_failed",
      details: error instanceof Error ? error.message : String(error),
    });
  }
});

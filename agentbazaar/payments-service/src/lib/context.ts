import type { ActionContext } from "@goatnetwork/agentkit/core";
import { randomUUID } from "node:crypto";
import { config } from "./config.js";

export function buildContext(overrides: Partial<ActionContext> = {}): ActionContext {
  return {
    traceId: randomUUID(),
    network: config.network,
    now: Date.now(),
    ...overrides,
  };
}

import type { NextFunction, Request, Response } from "express";
import { config } from "./config.js";

/**
 * Shared-secret auth between the Laravel backend and this internal service.
 * Not exposed publicly — Laravel is the only intended caller. Skipped entirely
 * when PAYMENTS_SERVICE_TOKEN is unset, which is only acceptable for local dev.
 */
export function requireServiceToken(req: Request, res: Response, next: NextFunction) {
  if (!config.serviceToken) {
    next();
    return;
  }

  const header = req.header("authorization");
  const provided = header?.startsWith("Bearer ") ? header.slice(7) : undefined;

  if (provided !== config.serviceToken) {
    res.status(401).json({ error: "unauthorized" });
    return;
  }

  next();
}

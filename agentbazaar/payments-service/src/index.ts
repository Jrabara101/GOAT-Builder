import express from "express";
import { config } from "./lib/config.js";
import { requireServiceToken } from "./lib/auth.js";
import { paymentsRouter } from "./routes/payments.js";
import { identityRouter } from "./routes/identity.js";

const app = express();
app.use(express.json());

app.get("/health", (_req, res) => {
  res.json({
    status: "ok",
    network: config.network,
    demoMock: config.demoMock,
  });
});

app.use(requireServiceToken);
app.use("/payments", paymentsRouter);
app.use("/identity", identityRouter);

app.listen(config.port, () => {
  const mode = config.demoMock ? "DEMO_MOCK (no real chain calls)" : `LIVE (${config.network})`;
  console.log(`agentbazaar payments-service listening on http://127.0.0.1:${config.port} [${mode}]`);
});

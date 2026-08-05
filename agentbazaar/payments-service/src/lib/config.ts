import "dotenv/config";

type GoatNetworkKey = "goat-mainnet" | "goat-testnet";

function requireEnv(name: string): string {
  const value = process.env[name];
  if (!value) {
    throw new Error(`Missing required env var: ${name}`);
  }
  return value;
}

const network = (process.env.GOAT_NETWORK ?? "goat-testnet") as GoatNetworkKey;

if (network !== "goat-mainnet" && network !== "goat-testnet") {
  throw new Error(`GOAT_NETWORK must be "goat-mainnet" or "goat-testnet", got "${network}"`);
}

export const config = {
  port: Number(process.env.PORT ?? 4402),
  network,
  demoMock: process.env.DEMO_MOCK === "true",
  // Only required when demoMock is false — checked lazily by getWallet(), not at import time,
  // so `npm run dev` with DEMO_MOCK=true works without a funded key.
  privateKey: process.env.GOAT_PRIVATE_KEY,
  serviceToken: process.env.PAYMENTS_SERVICE_TOKEN,
  rpcUrl:
    process.env.GOAT_RPC_URL ??
    (network === "goat-mainnet" ? "https://rpc.goat.network" : "https://rpc.testnet3.goat.network"),
  usdcAddress: process.env.GOAT_USDC_ADDRESS,
} as const;

export function requirePrivateKey(): string {
  return requireEnv("GOAT_PRIVATE_KEY");
}

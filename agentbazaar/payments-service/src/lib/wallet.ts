import { ethers } from "ethers";
import { EvmWalletProvider } from "@goatnetwork/agentkit/core";
import { config, requirePrivateKey } from "./config.js";

let cachedWallet: EvmWalletProvider | undefined;

/**
 * The signer used for both ERC-8004 registration and x402 settlement.
 * Lazily constructed so DEMO_MOCK=true never requires GOAT_PRIVATE_KEY.
 */
export function getWallet(): EvmWalletProvider {
  if (cachedWallet) return cachedWallet;

  const privateKey = requirePrivateKey();
  const provider = new ethers.JsonRpcProvider(config.rpcUrl);
  const signer = new ethers.Wallet(privateKey, provider);

  cachedWallet = new EvmWalletProvider(signer, provider, config.network);
  return cachedWallet;
}

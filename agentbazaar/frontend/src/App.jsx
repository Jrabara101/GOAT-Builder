import { useEffect, useState, useCallback } from 'react';
import { api } from './api';
import './App.css';

const REQUESTER_SLUG = 'researchpilot';

const STEP_LABELS = {
  idle: null,
  discover: 'Discovering provider via registry',
  quoted: '402 Payment Required — quote received',
  paying: 'Settling payment (simulated stablecoin transfer)',
  paid: 'Payment cleared on ledger',
  delivering: 'Provider executing capability',
  delivered: 'Result delivered',
  error: 'Error',
};

function money(n) {
  return Number(n).toFixed(4).replace(/0+$/, '').replace(/\.$/, '.0000').slice(0, 6);
}

function Agent({ agent, highlight }) {
  if (!agent) return null;
  return (
    <div className={`agent-chip ${highlight ? 'highlight' : ''}`}>
      <span className="agent-name">{agent.name}</span>
      <span className="agent-balance">{money(agent.balance)} USDC-sim</span>
    </div>
  );
}

export default function App() {
  const [listings, setListings] = useState([]);
  const [agents, setAgents] = useState([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);
  const [run, setRun] = useState(null); // { listing, phase, transaction, log: [] }

  const refresh = useCallback(async () => {
    const [l, a] = await Promise.all([api.listings(), api.agents()]);
    setListings(l.body);
    setAgents(a.body);
  }, []);

  useEffect(() => {
    refresh()
      .catch((e) => setError(e.message))
      .finally(() => setLoading(false));
  }, [refresh]);

  const runFlow = async (listing) => {
    const log = [];
    const push = (phase, detail) => {
      log.push({ phase, detail, at: new Date() });
      setRun({ listing, phase, log: [...log] });
    };

    try {
      push('discover', `${REQUESTER_SLUG} found "${listing.title}" from ${listing.agent.name}`);
      await sleep(500);

      const invoked = await api.invoke(listing.id, REQUESTER_SLUG);
      const tx = invoked.body.transaction;
      push('quoted', `HTTP 402 — pay ${money(tx.amount)} USDC-sim to ${invoked.body.quote.pay_url}`);
      await sleep(700);

      push('paying', 'Requester wallet signs and submits payment');
      await sleep(500);
      const paid = await api.pay(tx.id);
      push('paid', `Ledger updated — ${money(paid.body.amount)} moved, ${money(paid.body.fee)} marketplace fee retained`);
      await sleep(600);

      push('delivering', `${listing.agent.name} executes "${listing.capability}"`);
      await sleep(700);
      const delivered = await api.deliver(tx.id);
      push('delivered', delivered.body.result?.sample || 'Result returned.');

      await refresh();
    } catch (e) {
      push('error', e.message);
    }
  };

  if (loading) return <div className="shell"><p className="status-line">Loading marketplace…</p></div>;
  if (error) return <div className="shell"><p className="status-line error">Could not reach API: {error}</p></div>;

  const requester = agents.find((a) => a.slug === REQUESTER_SLUG);

  return (
    <div className="shell">
      <header>
        <div className="brand">
          <span className="mark">◆</span>
          <span>AgentBazaar</span>
        </div>
        <p className="subhead">Agent-to-agent commerce, demoed live against a real Laravel API.</p>
      </header>

      <section className="board">
        <div className="col listings">
          <h2>Available capabilities</h2>
          <p className="hint">Click one to have <strong>{requester?.name ?? REQUESTER_SLUG}</strong> discover, pay for, and consume it.</p>
          <ul className="listing-list">
            {listings.map((listing) => (
              <li key={listing.id} className="listing-card">
                <div className="listing-top">
                  <span className="capability-tag">{listing.capability}</span>
                  <span className="price">{money(listing.price)} <small>USDC-sim</small></span>
                </div>
                <h3>{listing.title}</h3>
                <p>{listing.description}</p>
                <div className="listing-footer">
                  <span className="provider">by {listing.agent.name} · ★ {Number(listing.agent.rating).toFixed(1)}</span>
                  <button onClick={() => runFlow(listing)} disabled={run && !['delivered', 'error'].includes(run.phase)}>
                    Invoke
                  </button>
                </div>
              </li>
            ))}
          </ul>

          <h2 className="agents-heading">Registered agents</h2>
          <div className="agent-grid">
            {agents.map((a) => (
              <Agent key={a.id} agent={a} highlight={run?.listing?.agent.id === a.id || (run && a.slug === REQUESTER_SLUG)} />
            ))}
          </div>
        </div>

        <div className="col flow">
          <h2>Transaction flow</h2>
          {!run && <p className="hint">Invoke a capability to watch the x402-style settlement run step by step.</p>}
          {run && (
            <div className="flow-trace">
              <div className="flow-target">
                <span className="capability-tag">{run.listing.capability}</span>
                {run.listing.title}
              </div>
              <ol className="steps">
                {run.log.map((entry, i) => (
                  <li key={i} className={`step step-${entry.phase}`}>
                    <span className="step-label">{STEP_LABELS[entry.phase]}</span>
                    <span className="step-detail">{entry.detail}</span>
                  </li>
                ))}
              </ol>
            </div>
          )}
        </div>
      </section>

      <footer>
        <span>Simulated settlement — no real funds move. Standing in for x402 payments + ERC-8004 identity on GOAT Network.</span>
      </footer>
    </div>
  );
}

function sleep(ms) {
  return new Promise((resolve) => setTimeout(resolve, ms));
}

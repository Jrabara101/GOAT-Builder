const BASE = 'http://127.0.0.1:8000/api';

async function request(path, options = {}) {
  const res = await fetch(`${BASE}${path}`, {
    headers: { 'Content-Type': 'application/json' },
    ...options,
  });

  const body = await res.json().catch(() => null);

  if (!res.ok && res.status !== 402) {
    const message = body?.message || `Request failed (${res.status})`;
    throw new Error(message);
  }

  return { status: res.status, body };
}

export const api = {
  listings: () => request('/listings'),
  agents: () => request('/agents'),
  invoke: (listingId, requesterSlug) =>
    request(`/invoke/${listingId}`, {
      method: 'POST',
      body: JSON.stringify({ requester_slug: requesterSlug }),
    }),
  pay: (transactionId) => request(`/pay/${transactionId}`, { method: 'POST' }),
  deliver: (transactionId) => request(`/deliver/${transactionId}`, { method: 'POST' }),
};

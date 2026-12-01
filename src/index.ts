/**
 * JLJ Treasury — Zero-Dependency TypeScript / Node 20+ Client SDK (v1.0.0)
 * Operated by JLJ Lab
 */

export interface JljTreasuryConfig {
  apiKey?: string;
  baseUrl?: string;
  sandboxDemo?: boolean;
}

export class JljTreasuryClient {
  private readonly baseUrl: string;
  private readonly apiKey?: string;
  private readonly sandboxDemo: boolean;

  constructor(config: JljTreasuryConfig = {}) {
    this.baseUrl = (config.baseUrl || 'https://treasury-api.specgrid-api.workers.dev').replace(/\/+$/, '');
    this.apiKey = config.apiKey;
    this.sandboxDemo = config.sandboxDemo ?? !config.apiKey;
  }

  private async post<T = Record<string, unknown>>(route: string, body: Record<string, unknown>): Promise<T> {
    const headers: Record<string, string> = { 'Content-Type': 'application/json' };
    if (this.apiKey) headers.Authorization = `Bearer ${this.apiKey}`;
    else if (this.sandboxDemo) headers['X-JLJ-Sandbox'] = 'demo';

    const resp = await fetch(`${this.baseUrl}${route}`, {
      method: 'POST',
      headers,
      body: JSON.stringify(body)
    });
    const data = (await resp.json()) as T & { error?: string };
    if (!resp.ok) throw new Error(`JLJ Treasury HTTP ${resp.status}: ${data.error || JSON.stringify(data)}`);
    return data;
  }

  parseNorma43(content: string) {
    return this.post('/api/v1/norma43/parse', { content });
  }

  validateCreditorId(creditorId: string) {
    return this.post('/api/v1/sepa/creditor-id', { mode: 'validate', creditorId });
  }

  generateCreditorId(countryCode: string, nationalId: string, businessCode = '000') {
    return this.post('/api/v1/sepa/creditor-id', { mode: 'generate', countryCode, nationalId, businessCode });
  }

  generatePain001(payload: Record<string, unknown>) {
    return this.post('/api/v1/sepa/pain001', payload);
  }

  generatePain008(payload: Record<string, unknown>) {
    return this.post('/api/v1/sepa/pain008', payload);
  }

  parseCamt053(xml: string) {
    return this.post('/api/v1/camt053/parse', { xml });
  }

  reconcileInvoices(movements: unknown[], openInvoices: unknown[], options: { toleranceCents?: number; minConfidenceScore?: number } = {}) {
    return this.post('/api/v1/reconcile', { movements, openInvoices, ...options });
  }
}

#!/usr/bin/env node
/**
 * JLJ Treasury Zero-Dependency Stdio MCP Server (v1.0.0)
 * Operated by JLJ Lab — Bridges stdio JSON-RPC 2.0 to https://treasury-api.specgrid-api.workers.dev/mcp
 */

import readline from 'node:readline';

const BASE_URL = (process.env.JLJ_TREASURY_BASE_URL || 'https://treasury-api.specgrid-api.workers.dev').replace(/\/+$/, '');
const API_KEY = process.env.JLJ_TREASURY_API_KEY || '';

const rl = readline.createInterface({ input: process.stdin, crlfDelay: Infinity });

rl.on('line', async (line) => {
  const trimmed = line.trim();
  if (!trimmed) return;
  let req;
  try {
    req = JSON.parse(trimmed);
  } catch {
    return;
  }

  const headers = { 'Content-Type': 'application/json' };
  if (API_KEY) headers.Authorization = `Bearer ${API_KEY}`;
  else headers['X-JLJ-Sandbox'] = 'demo';

  try {
    const resp = await fetch(`${BASE_URL}/mcp`, {
      method: 'POST',
      headers,
      body: JSON.stringify(req)
    });
    const data = await resp.json();
    if (req.id !== undefined) {
      process.stdout.write(JSON.stringify(data) + '\n');
    }
  } catch (err) {
    if (req.id !== undefined) {
      process.stdout.write(
        JSON.stringify({ jsonrpc: '2.0', id: req.id, error: { code: -32000, message: String(err) } }) + '\n'
      );
    }
  }
});

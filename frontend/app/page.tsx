'use client';

import { useCallback, useEffect, useState } from 'react';
import { api } from '@/lib/api';
import { FIELDS, Features, defaultFeatures, validateCredentials, validateFeatures } from '@/lib/validation';

type User = { id: number; name: string; email: string };
type Prediction = { prediction: number; label: string; probabilities: number[]; classes: number[]; engine?: string };
type RecordRow = Record<string, number>;
type HistoryItem = { id: number; input: Features; prediction: Prediction; created_at: string };
type ModelInfo = { best_model?: string; n_trees?: number; test_rows?: number; train_rows?: number; results?: Record<string, Record<string, number>> };

export default function Home() {
  const [token, setToken] = useState<string | null>(null);
  const [user, setUser] = useState<User | null>(null);
  const [mode, setMode] = useState<'login' | 'register'>('login');
  const [form, setForm] = useState({ name: '', email: '', password: '' });
  const [msg, setMsg] = useState<{ text: string; ok: boolean } | null>(null);
  const [records, setRecords] = useState<RecordRow[]>([]);
  const [total, setTotal] = useState(0);
  const [page, setPage] = useState(1);
  const [features, setFeatures] = useState<Record<string, string>>(
    Object.fromEntries(Object.entries(defaultFeatures()).map(([k, v]) => [k, String(v)]))
  );
  const [result, setResult] = useState<Prediction | null>(null);
  const [parity, setParity] = useState<string | null>(null);
  const [history, setHistory] = useState<HistoryItem[]>([]);
  const [info, setInfo] = useState<ModelInfo | null>(null);
  const [busy, setBusy] = useState(false);

  const say = (text: string, ok = false) => setMsg({ text, ok });

  const loadRecords = useCallback(async (p: number) => {
    try {
      const d = await api<{ items: RecordRow[]; total: number }>(`/api/records?page=${p}&limit=8`);
      setRecords(d.items);
      setTotal(d.total);
    } catch (e) {
      say((e as Error).message);
    }
  }, []);

  const loadHistory = useCallback(async (t: string) => {
    try {
      setHistory((await api<{ items: HistoryItem[] }>('/api/predictions', { token: t })).items);
    } catch (e) {
      say((e as Error).message);
    }
  }, []);

  useEffect(() => {
    loadRecords(page);
  }, [page, loadRecords]);

  useEffect(() => {
    api<ModelInfo>('/api/model-info').then(setInfo).catch(() => setInfo(null));
  }, []);

  async function submitAuth() {
    const err = validateCredentials(form.email, form.password) ?? (mode === 'register' && !form.name ? 'Name is required' : null);
    if (err) return say(err);
    setBusy(true);
    try {
      const d = await api<{ user: User; token: string }>(`/api/${mode}`, { method: 'POST', body: form });
      setToken(d.token);
      setUser(d.user);
      say(`Welcome, ${d.user.name}`, true);
      loadHistory(d.token);
    } catch (e) {
      say((e as Error).message);
    } finally {
      setBusy(false);
    }
  }

  async function predict() {
    const errors = validateFeatures(features);
    if (errors.length) return say(errors[0]);
    setBusy(true);
    try {
      const body = Object.fromEntries(Object.entries(features).map(([k, v]) => [k, Number(v)]));
      const d = await api<{ prediction: Prediction }>('/api/predict', { method: 'POST', body, token });
      setResult(d.prediction);
      setParity(null);
      say('Prediction received from the research model', true);
      if (token) loadHistory(token);
    } catch (e) {
      say((e as Error).message);
    } finally {
      setBusy(false);
    }
  }

  async function verifyParity() {
    if (!result) return;
    try {
      const body = Object.fromEntries(Object.entries(features).map(([k, v]) => [k, Number(v)]));
      const d = await api<{ prediction: Prediction }>('/api/predict/reference', { method: 'POST', body, token });
      const diff = Math.max(...result.probabilities.map((p, i) => Math.abs(p - d.prediction.probabilities[i])));
      setParity(d.prediction.prediction === result.prediction && diff < 1e-6
        ? `✔ Python scikit-learn gives the identical class (max probability difference ${diff.toExponential(1)})`
        : `✘ mismatch with Python reference (Δ ${diff.toExponential(1)})`);
    } catch (e) {
      say((e as Error).message);
    }
  }

  function loadRecordIntoForm(r: RecordRow) {
    setFeatures(Object.fromEntries(FIELDS.map((f) => [f.key, String(r[f.key])])));
    say(`Loaded record #${r.id} (true cover type ${r.Cover_Type}) into the form`, true);
  }

  return (
    <>
      <header>
        <h1>🌲 Covertype Research Platform</h1>
        <span>{user ? `${user.name} (${user.email})` : 'Not signed in'}</span>
      </header>
      <main>
        {msg && <div className={`card ${msg.ok ? 'ok' : 'err'}`} data-testid="message">{msg.text}</div>}

        {!user && (
          <section className="card">
            <h2>{mode === 'login' ? 'Sign in' : 'Create account'}</h2>
            <div className="grid">
              {mode === 'register' && (
                <label>Name<input data-testid="name" value={form.name} onChange={(e) => setForm({ ...form, name: e.target.value })} /></label>
              )}
              <label>Email<input data-testid="email" value={form.email} onChange={(e) => setForm({ ...form, email: e.target.value })} /></label>
              <label>Password<input data-testid="password" type="password" value={form.password} onChange={(e) => setForm({ ...form, password: e.target.value })} /></label>
            </div>
            <div className="row">
              <button disabled={busy} onClick={submitAuth}>{mode === 'login' ? 'Sign in' : 'Register'}</button>
              <button className="secondary" onClick={() => setMode(mode === 'login' ? 'register' : 'login')}>
                {mode === 'login' ? 'Need an account?' : 'Have an account?'}
              </button>
            </div>
          </section>
        )}

        {info?.best_model && (
          <section className="card">
            <h2>Research model</h2>
            <span className="badge">{info.best_model}</span> {info.n_trees} trees · trained on {info.train_rows} rows, tested on {info.test_rows}.
            <table>
              <thead><tr><th>Model</th><th>Accuracy</th><th>F1</th><th>ROC-AUC</th></tr></thead>
              <tbody>
                {Object.entries(info.results ?? {}).map(([name, r]) => (
                  <tr key={name}><td>{name}</td><td>{(r.test_accuracy * 100).toFixed(2)}%</td><td>{(r.f1 * 100).toFixed(2)}%</td><td>{(r.roc_auc * 100).toFixed(2)}%</td></tr>
                ))}
              </tbody>
            </table>
          </section>
        )}

        <section className="card">
          <h2>Dataset catalog ({total} records)</h2>
          <table>
            <thead><tr><th>ID</th><th>Elevation</th><th>Slope</th><th>Wilderness</th><th>Soil</th><th>Cover type</th><th></th></tr></thead>
            <tbody>
              {records.map((r) => (
                <tr key={r.id}>
                  <td>{r.id}</td><td>{r.Elevation}</td><td>{r.Slope}</td><td>{r.Wilderness_Area}</td><td>{r.Soil_Type}</td><td>{r.Cover_Type}</td>
                  <td><button className="secondary" onClick={() => loadRecordIntoForm(r)}>Use</button></td>
                </tr>
              ))}
            </tbody>
          </table>
          <div className="row">
            <button className="secondary" disabled={page === 1} onClick={() => setPage(page - 1)}>Prev</button>
            <span>Page {page}</span>
            <button className="secondary" disabled={page * 8 >= total} onClick={() => setPage(page + 1)}>Next</button>
          </div>
        </section>

        <section className="card">
          <h2>Predict forest cover type</h2>
          {!user && <p>Sign in to submit features to the model.</p>}
          <div className="grid">
            {FIELDS.map((f) => (
              <label key={f.key}>{f.label}
                {f.kind === 'select' ? (
                  <select data-testid={`f-${f.key}`} value={features[f.key]} onChange={(e) => setFeatures({ ...features, [f.key]: e.target.value })}>
                    {f.options.map((o) => <option key={o} value={o}>{o}</option>)}
                  </select>
                ) : (
                  <input data-testid={`f-${f.key}`} value={features[f.key]} onChange={(e) => setFeatures({ ...features, [f.key]: e.target.value })} />
                )}
              </label>
            ))}
          </div>
          <div className="row">
            <button disabled={!user || busy} onClick={predict} data-testid="predict">Predict</button>
            {result && (
              <span className="ok" data-testid="result">
                → {result.label} (class {result.prediction}) · confidence {(Math.max(...result.probabilities) * 100).toFixed(1)}%
              </span>
            )}
            {result && <button className="secondary" onClick={verifyParity}>Verify with Python reference</button>}
          </div>
          {parity && <p data-testid="parity" className={parity.startsWith('✔') ? 'ok' : 'err'}>{parity}</p>}
        </section>

        {user && (
          <section className="card">
            <h2>Your prediction history</h2>
            <table>
              <thead><tr><th>#</th><th>Elevation</th><th>Result</th><th>When</th></tr></thead>
              <tbody>
                {history.map((h) => (
                  <tr key={h.id}><td>{h.id}</td><td>{h.input.Elevation}</td><td>{h.prediction.label}</td><td>{h.created_at}</td></tr>
                ))}
              </tbody>
            </table>
          </section>
        )}
      </main>
    </>
  );
}

'use client';

import { useState, useEffect, useRef } from 'react';
import { getRecaptchaToken, loadRecaptcha } from '../../lib/recaptcha';

const API_BASE = process.env.NEXT_PUBLIC_API_URL || '/api';

function resolveImageUrl(url) {
  if (!url) return '';
  if (url.startsWith('http')) return url;
  return (process.env.NEXT_PUBLIC_STATIC_BASE || '') + url;
}

const MONTHS = ['jan','feb','már','ápr','máj','jún','júl','aug','sze','okt','nov','dec'];
function formatDate(d) {
  if (!d) return null;
  const [y, m, day] = d.split('-');
  return `${day}. ${MONTHS[parseInt(m,10)-1]}. ${y}.`;
}

function formatTime(t) {
  if (!t) return null;
  return t.slice(0, 5);
}

const COLOR_MAP = {
  green:  { bg: 'rgba(46,196,122,0.10)',  border: '#2ec47a', tag: '#1a7a4a', btn: '#2ec47a' },
  orange: { bg: 'rgba(245,158,11,0.10)',  border: '#f59e0b', tag: '#b45309', btn: '#f59e0b' },
  blue:   { bg: 'rgba(48,97,199,0.10)',   border: '#3061c7', tag: '#1e40af', btn: '#3061c7' },
  purple: { bg: 'rgba(155,109,255,0.10)', border: '#9b6dff', tag: '#6d28d9', btn: '#9b6dff' },
  pink:   { bg: 'rgba(236,72,153,0.10)',  border: '#ec4899', tag: '#be185d', btn: '#ec4899' },
};

export default function HighlightSection({ section }) {
  const { settings = {} } = section;
  const [program, setProgram] = useState(null);
  const [modal, setModal] = useState(false);
  const [form, setForm] = useState({ name: '', email: '', phone: '', message: '' });
  const [formState, setFormState] = useState('idle');
  const cardRef = useRef(null);

  useEffect(() => {
    fetch(`${API_BASE}/programs`)
      .then(r => r.json())
      .then(data => {
        const list = Array.isArray(data) ? data : [];
        if (list.length > 0) setProgram(list[list.length - 1]);
      })
      .catch(() => {});
  }, []);

  useEffect(() => {
    const card = cardRef.current;
    if (!card || !program) return;
    const observer = new IntersectionObserver(
      entries => entries.forEach(e => { if (e.isIntersecting) { e.target.classList.add('visible'); observer.unobserve(e.target); } }),
      { threshold: 0.15 }
    );
    observer.observe(card);
    return () => observer.disconnect();
  }, [program]);

  useEffect(() => {
    if (!modal) return;
    const onKey = e => { if (e.key === 'Escape') setModal(false); };
    window.addEventListener('keydown', onKey);
    return () => window.removeEventListener('keydown', onKey);
  }, [modal]);

  async function submitRegistration(e) {
    e.preventDefault();
    if (!form.name || !form.email) return;
    setFormState('loading');
    const token = await getRecaptchaToken('register');
    try {
      const res = await fetch(`${API_BASE}/programs/${program.id}/register`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ ...form, recaptcha_token: token }),
      });
      const data = await res.json();
      if (!res.ok) throw new Error(data.error || 'Hiba');
      setFormState('success');
    } catch (ex) {
      setFormState('error:' + ex.message);
    }
  }

  if (!program) return null;

  const c = COLOR_MAP[program.color] || COLOR_MAP.green;
  const details = program.details ? program.details.split('\n').filter(Boolean) : [];
  const dateStr = formatDate(program.date_start);
  const dateEnd = program.date_end && program.date_end !== program.date_start ? formatDate(program.date_end) : null;
  const timeStr = formatTime(program.time_start);

  return (
    <section className="section programs-highlight">
      <div className="container">
        {settings.title && (
          <div className="section-header">
            <h2 className="section-title">{settings.title}</h2>
          </div>
        )}

        <div
          className="highlight-card"
          ref={cardRef}
          data-animate
          style={{ '--c-border': c.border, '--c-bg': c.bg, borderColor: c.border, background: c.bg }}
        >
          {program.image_url && (
            <div className="highlight-visual">
              <img
                src={resolveImageUrl(program.image_url)}
                alt={program.title}
                style={{ width: '100%', height: '100%', objectFit: 'cover', borderRadius: '16px' }}
              />
            </div>
          )}

          <div className="highlight-content">
            {program.price && (
              <span className="highlight-badge" style={{ background: c.border }}>{program.price}</span>
            )}

            <h3>{program.title}</h3>

            {(dateStr || program.location) && (
              <p style={{ fontSize: '0.88rem', color: '#6b7280', margin: '4px 0 10px', display: 'flex', gap: '16px', flexWrap: 'wrap' }}>
                {dateStr && <span>📅 {dateStr}{timeStr ? `, ${timeStr}` : ''}{dateEnd ? ` – ${dateEnd}` : ''}</span>}
                {program.location && <span>📍 {program.location}</span>}
              </p>
            )}

            {program.description && <p>{program.description}</p>}

            {details.length > 0 && (
              <ul className="highlight-features">
                {details.map((d, i) => (
                  <li key={i}>
                    <span className="hf-dot" style={{ background: c.border }} />
                    {d}
                  </li>
                ))}
              </ul>
            )}

            {Number(program.registration_open) ? (
              <button
                className="btn btn-green"
                style={{ background: c.btn, borderColor: c.btn, color: '#fff', marginTop: '8px' }}
                onMouseEnter={loadRecaptcha}
                onClick={() => { loadRecaptcha(); setModal(true); setForm({ name: '', email: '', phone: '', message: '' }); setFormState('idle'); }}
              >
                Jelentkezés
              </button>
            ) : (
              <span style={{ display: 'inline-block', marginTop: '8px', fontSize: '0.88rem', color: '#9ca3af', fontWeight: 700 }}>
                Jelentkezés lezárva
              </span>
            )}

            <a href="/programok" style={{ display: 'inline-block', marginTop: '12px', marginLeft: '12px', fontSize: '0.88rem', color: c.tag, fontWeight: 700, textDecoration: 'none' }}>
              Összes program →
            </a>
          </div>
        </div>
      </div>

      {modal && (
        <div className="reg-overlay" onClick={() => setModal(false)}>
          <div className="reg-modal" onClick={e => e.stopPropagation()}>
            <button className="reg-modal-close" onClick={() => setModal(false)} aria-label="Bezárás">×</button>
            <h2 className="reg-modal-title">Jelentkezés</h2>
            <p className="reg-modal-prog">{program.title}</p>

            {formState === 'success' ? (
              <div className="reg-success">
                <div className="reg-success-icon">✓</div>
                <h3>Sikeres jelentkezés!</h3>
                <p>Köszönjük, hamarosan felvesszük veled a kapcsolatot.</p>
                <button className="pcn-btn" style={{ background: '#2ec47a', marginTop: '16px' }} onClick={() => setModal(false)}>Bezárás</button>
              </div>
            ) : (
              <form onSubmit={submitRegistration} className="reg-form">
                <div className="form-group">
                  <label>Név *</label>
                  <input
                    type="text" required
                    value={form.name}
                    onChange={e => setForm(f => ({ ...f, name: e.target.value }))}
                    placeholder="Teljes neve"
                  />
                </div>
                <div className="form-group">
                  <label>E-mail cím *</label>
                  <input
                    type="email" required
                    value={form.email}
                    onChange={e => setForm(f => ({ ...f, email: e.target.value }))}
                    placeholder="pelda@email.hu"
                  />
                </div>
                <div className="form-group">
                  <label>Telefonszám</label>
                  <input
                    type="tel"
                    value={form.phone}
                    onChange={e => setForm(f => ({ ...f, phone: e.target.value }))}
                    placeholder="+36 30 123 4567"
                  />
                </div>
                <div className="form-group">
                  <label>Üzenet / kérdés</label>
                  <textarea
                    rows="3"
                    value={form.message}
                    onChange={e => setForm(f => ({ ...f, message: e.target.value }))}
                    placeholder="Opcionális megjegyzés..."
                  />
                </div>
                {formState.startsWith('error') && (
                  <p className="reg-error">{formState.replace('error:', '')}</p>
                )}
                <button
                  type="submit"
                  className="pcn-btn"
                  style={{ background: c.btn, width: '100%' }}
                  disabled={formState === 'loading'}
                >
                  {formState === 'loading' ? 'Küldés...' : 'Jelentkezés elküldése'}
                </button>
              </form>
            )}
          </div>
        </div>
      )}
    </section>
  );
}

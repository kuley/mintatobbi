'use client';

import { useState, useEffect } from 'react';
import { useParams } from 'next/navigation';
import Link from 'next/link';
import { getRecaptchaToken, loadRecaptcha } from '../../../lib/recaptcha';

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
  green:  { bg: 'rgba(46,196,122,0.08)',  border: '#2ec47a', tag: '#1a7a4a', btn: '#2ec47a' },
  orange: { bg: 'rgba(245,158,11,0.08)',  border: '#f59e0b', tag: '#b45309', btn: '#f59e0b' },
  blue:   { bg: 'rgba(48,97,199,0.08)',   border: '#3061c7', tag: '#1e40af', btn: '#3061c7' },
  purple: { bg: 'rgba(155,109,255,0.08)', border: '#9b6dff', tag: '#6d28d9', btn: '#9b6dff' },
  pink:   { bg: 'rgba(236,72,153,0.08)',  border: '#ec4899', tag: '#be185d', btn: '#ec4899' },
};

export default function ProgramDetailClient() {
  const params = useParams();
  const routerSlug = params?.slug;
  // When Apache serves _placeholder/index.html for an unknown slug, the router
  // sees "_placeholder" but the real slug is in the browser URL path segment.
  const slug = (routerSlug === '_placeholder' || !routerSlug)
    ? (typeof window !== 'undefined'
        ? window.location.pathname.replace(/\/$/, '').split('/').pop()
        : routerSlug)
    : routerSlug;
  const [prog, setProg] = useState(null);
  const [notFound, setNotFound] = useState(false);
  const [modalOpen, setModalOpen] = useState(false);
  const [form, setForm] = useState({ name: '', email: '', phone: '', message: '' });
  const [formState, setFormState] = useState('idle');

  useEffect(() => {
    if (!slug || slug === '_placeholder') return;
    fetch(`${API_BASE}/programs/${slug}`)
      .then(r => {
        if (!r.ok) { setNotFound(true); return null; }
        return r.json();
      })
      .then(data => { if (data) setProg(data); })
      .catch(() => setNotFound(true));
  }, [slug]);

  useEffect(() => {
    if (!modalOpen) return;
    const onKey = e => { if (e.key === 'Escape') setModalOpen(false); };
    window.addEventListener('keydown', onKey);
    return () => window.removeEventListener('keydown', onKey);
  }, [modalOpen]);

  async function submitRegistration(e) {
    e.preventDefault();
    if (!form.name || !form.email) return;
    setFormState('loading');
    const token = await getRecaptchaToken('register');
    try {
      const res = await fetch(`${API_BASE}/programs/${prog.id}/register`, {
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

  function openModal() {
    loadRecaptcha();
    setModalOpen(true);
    setForm({ name: '', email: '', phone: '', message: '' });
    setFormState('idle');
  }

  if (notFound) return (
    <div className="news-detail-notfound">
      <p>A program nem található.</p>
      <Link href="/programok/" className="btn btn-primary">Vissza a programokhoz</Link>
    </div>
  );

  if (!prog) return (
    <div className="news-detail-loading">
      <div className="news-detail-spinner" />
    </div>
  );

  const c = COLOR_MAP[prog.color] || COLOR_MAP.green;
  const details = prog.details ? prog.details.split('\n').filter(Boolean) : [];
  const dateStr = formatDate(prog.date_start);
  const dateEnd = prog.date_end && prog.date_end !== prog.date_start ? formatDate(prog.date_end) : null;
  const timeStr = formatTime(prog.time_start);

  return (
    <article className="program-detail" style={{ '--c-border': c.border, '--c-bg': c.bg }}>
      <div className="program-detail-hero" style={{ background: c.bg, borderBottom: `2px solid ${c.border}` }}>
        <div className="container">
          <Link href="/programok/" className="news-detail-back">← Vissza a programokhoz</Link>
          <div className="pcn-meta" style={{ marginTop: 12 }}>
            {dateStr && <span className="pcn-date">{dateStr}{timeStr ? `, ${timeStr}` : ''}{dateEnd ? ` – ${dateEnd}` : ''}</span>}
            {prog.location && <span className="pcn-location">📍 {prog.location}</span>}
          </div>
          <h1 className="news-detail-title">{prog.title}</h1>
        </div>
      </div>

      {prog.image_url && (
        <div className="news-detail-image-wrap">
          <div className="container">
            <img src={resolveImageUrl(prog.image_url)} alt={prog.title} className="news-detail-image" />
          </div>
        </div>
      )}

      <div className="container">
        <div className="news-detail-body">
          {prog.description && <p>{prog.description}</p>}
          {details.length > 0 && (
            <ul className="pcn-details" style={{ marginTop: 16 }}>
              {details.map((d, j) => (
                <li key={j} style={{ '--dot': c.border }}>{d}</li>
              ))}
            </ul>
          )}
        </div>

        <div className="pcn-footer" style={{ maxWidth: 760, margin: '0 auto', borderTop: 'none', paddingTop: 0 }}>
          {prog.price && <span className="pcn-price" style={{ color: c.tag }}>{prog.price}</span>}
          {Number(prog.registration_open) ? (
            <button className="pcn-btn" style={{ background: c.btn }} onMouseEnter={loadRecaptcha} onClick={openModal}>
              Jelentkezés
            </button>
          ) : (
            <span className="pcn-closed">Jelentkezés lezárva</span>
          )}
        </div>

        <div className="news-detail-footer">
          <Link href="/programok/" className="btn btn-outline">← Vissza a programokhoz</Link>
        </div>
      </div>

      {modalOpen && (
        <div className="reg-overlay" onClick={() => setModalOpen(false)}>
          <div className="reg-modal" onClick={e => e.stopPropagation()}>
            <button className="reg-modal-close" onClick={() => setModalOpen(false)} aria-label="Bezárás">×</button>
            <h2 className="reg-modal-title">Jelentkezés</h2>
            <p className="reg-modal-prog">{prog.title}</p>

            {formState === 'success' ? (
              <div className="reg-success">
                <div className="reg-success-icon">✓</div>
                <h3>Sikeres jelentkezés!</h3>
                <p>Köszönjük, hamarosan felvesszük veled a kapcsolatot.</p>
                <button className="pcn-btn" style={{ background: '#2ec47a', marginTop: '16px' }} onClick={() => setModalOpen(false)}>Bezárás</button>
              </div>
            ) : (
              <form onSubmit={submitRegistration} className={`reg-form${formState === 'loading' ? ' reg-form--loading' : ''}`}>
                <div className="form-group">
                  <label>Név *</label>
                  <input
                    type="text" required
                    value={form.name}
                    onChange={e => setForm(f => ({ ...f, name: e.target.value }))}
                    placeholder="Teljes neve"
                    disabled={formState === 'loading'}
                  />
                </div>
                <div className="form-group">
                  <label>E-mail cím *</label>
                  <input
                    type="email" required
                    value={form.email}
                    onChange={e => setForm(f => ({ ...f, email: e.target.value }))}
                    placeholder="pelda@email.hu"
                    disabled={formState === 'loading'}
                  />
                </div>
                <div className="form-group">
                  <label>Telefonszám</label>
                  <input
                    type="tel"
                    value={form.phone}
                    onChange={e => setForm(f => ({ ...f, phone: e.target.value }))}
                    placeholder="+36 30 123 4567"
                    disabled={formState === 'loading'}
                  />
                </div>
                <div className="form-group">
                  <label>Üzenet / kérdés</label>
                  <textarea
                    rows="3"
                    value={form.message}
                    onChange={e => setForm(f => ({ ...f, message: e.target.value }))}
                    placeholder="Opcionális megjegyzés..."
                    disabled={formState === 'loading'}
                  />
                </div>
                {formState.startsWith('error') && (
                  <p className="reg-error">{formState.replace('error:', '')}</p>
                )}
                <button
                  type="submit"
                  className="pcn-btn reg-submit-btn"
                  style={{ background: c.btn, width: '100%' }}
                  disabled={formState === 'loading'}
                >
                  {formState === 'loading' ? (
                    <>
                      <span className="reg-spinner" />
                      Küldés folyamatban…
                    </>
                  ) : 'Jelentkezés elküldése'}
                </button>
              </form>
            )}
          </div>
        </div>
      )}
    </article>
  );
}

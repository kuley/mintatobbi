'use client';

import { useState, useEffect, useRef } from 'react';
import { getRecaptchaToken, loadRecaptcha } from '../../lib/recaptcha';

const API_BASE = process.env.NEXT_PUBLIC_API_URL || '/api';

function resolveImageUrl(url) {
  if (!url) return '';
  if (url.startsWith('http')) return url;
  return (process.env.NEXT_PUBLIC_STATIC_BASE || '') + url;
}

const HU_MONTHS = ['Január','Február','Március','Április','Május','Június','Július','Augusztus','Szeptember','Október','November','December'];
const HU_DAYS_SHORT = ['H','K','Sze','Cs','P','Szo','V'];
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

const DESC_LIMIT = 80;
function truncate(text, limit) {
  if (!text || text.length <= limit) return { text, truncated: false };
  const cut = text.slice(0, limit).replace(/\s+\S*$/, '');
  return { text: cut + '…', truncated: true };
}

function CalendarView({ programs, onOpenModal }) {
  const today = new Date();
  const [calYear, setCalYear] = useState(today.getFullYear());
  const [calMonth, setCalMonth] = useState(today.getMonth());
  const [selected, setSelected] = useState(null);

  const firstDay = new Date(calYear, calMonth, 1);
  // Monday-first: 0=Mon..6=Sun
  const startOffset = (firstDay.getDay() + 6) % 7;
  const daysInMonth = new Date(calYear, calMonth + 1, 0).getDate();

  // Map programs to days
  const dayMap = {};
  programs.forEach(p => {
    if (!p.date_start) return;
    const [py, pm, pd] = p.date_start.split('-').map(Number);
    let [ey, em, ed] = p.date_end ? p.date_end.split('-').map(Number) : [py, pm, pd];
    if (py === calYear && pm - 1 === calMonth) {
      for (let d = pd; d <= (em - 1 === calMonth && ey === calYear ? ed : daysInMonth); d++) {
        if (!dayMap[d]) dayMap[d] = [];
        dayMap[d].push(p);
      }
    }
    // multi-month end
    if (ey === calYear && em - 1 === calMonth && py !== calYear || (ey === calYear && em - 1 === calMonth && pm - 1 !== calMonth)) {
      for (let d = 1; d <= ed; d++) {
        if (!dayMap[d]) dayMap[d] = [];
        if (!dayMap[d].includes(p)) dayMap[d].push(p);
      }
    }
  });

  const cells = [];
  for (let i = 0; i < startOffset; i++) cells.push(null);
  for (let d = 1; d <= daysInMonth; d++) cells.push(d);

  const selectedProgs = selected ? (dayMap[selected] || []) : [];

  return (
    <div className="prog-calendar">
      <div className="prog-cal-nav">
        <button className="prog-cal-btn" onClick={() => { if (calMonth === 0) { setCalMonth(11); setCalYear(y => y-1); } else setCalMonth(m => m-1); setSelected(null); }}>‹</button>
        <span className="prog-cal-title">{HU_MONTHS[calMonth]} {calYear}</span>
        <button className="prog-cal-btn" onClick={() => { if (calMonth === 11) { setCalMonth(0); setCalYear(y => y+1); } else setCalMonth(m => m+1); setSelected(null); }}>›</button>
      </div>
      <div className="prog-cal-grid">
        {HU_DAYS_SHORT.map(d => <div key={d} className="prog-cal-dayname">{d}</div>)}
        {cells.map((day, i) => {
          if (!day) return <div key={'e'+i} className="prog-cal-cell prog-cal-empty" />;
          const progs = dayMap[day] || [];
          const isToday = day === today.getDate() && calMonth === today.getMonth() && calYear === today.getFullYear();
          const isSelected = day === selected;
          return (
            <div
              key={day}
              className={`prog-cal-cell${progs.length ? ' has-event' : ''}${isToday ? ' is-today' : ''}${isSelected ? ' is-selected' : ''}`}
              onClick={() => setSelected(isSelected ? null : day)}
            >
              <span className="prog-cal-day-num">{day}</span>
              {progs.length > 0 && (
                <div className="prog-cal-dots">
                  {progs.slice(0,3).map(p => (
                    <span key={p.id} className="prog-cal-dot" style={{ background: COLOR_MAP[p.color]?.border || '#3061c7' }} />
                  ))}
                </div>
              )}
            </div>
          );
        })}
      </div>
      {selectedProgs.length > 0 && (
        <div className="prog-cal-events">
          {selectedProgs.map(p => {
            const c = COLOR_MAP[p.color] || COLOR_MAP.green;
            return (
              <div key={p.id} className="prog-cal-event" style={{ borderLeftColor: c.border }}>
                <div className="prog-cal-event-title">{p.title}</div>
                {formatTime(p.time_start) && <div className="prog-cal-event-loc">🕐 {formatTime(p.time_start)}</div>}
                {p.location && <div className="prog-cal-event-loc">📍 {p.location}</div>}
                {Number(p.registration_open) ? (
                  <button className="prog-cal-event-btn" style={{ background: c.btn }} onClick={() => onOpenModal(p)}>
                    Jelentkezés
                  </button>
                ) : (
                  <span className="pcn-closed">Jelentkezés lezárva</span>
                )}
              </div>
            );
          })}
        </div>
      )}
    </div>
  );
}

const COLOR_MAP = {
  green:  { bg: 'rgba(46,196,122,0.08)',  border: '#2ec47a', tag: '#1a7a4a', btn: '#2ec47a' },
  orange: { bg: 'rgba(245,158,11,0.08)',  border: '#f59e0b', tag: '#b45309', btn: '#f59e0b' },
  blue:   { bg: 'rgba(48,97,199,0.08)',   border: '#3061c7', tag: '#1e40af', btn: '#3061c7' },
  purple: { bg: 'rgba(155,109,255,0.08)', border: '#9b6dff', tag: '#6d28d9', btn: '#9b6dff' },
  pink:   { bg: 'rgba(236,72,153,0.08)',  border: '#ec4899', tag: '#be185d', btn: '#ec4899' },
};

export default function ProgramsSection({ section, initialPrograms }) {
  const { settings = {} } = section;
  const [programs, setPrograms] = useState(initialPrograms ?? []);
  const [modal, setModal] = useState(null);
  const [form, setForm] = useState({ name: '', email: '', phone: '', message: '' });
  const [formState, setFormState] = useState('idle');
  const [view, setView] = useState('list');
  const gridRef = useRef(null);

  useEffect(() => {
    if (initialPrograms) return;
    fetch(`${API_BASE}/programs`)
      .then(r => r.json())
      .then(data => setPrograms(Array.isArray(data) ? data : []))
      .catch(() => {});
  }, [initialPrograms]);

  useEffect(() => {
    const grid = gridRef.current;
    if (!grid || programs.length === 0) return;
    const observer = new IntersectionObserver(
      entries => entries.forEach(e => { if (e.isIntersecting) { e.target.classList.add('visible'); observer.unobserve(e.target); } }),
      { threshold: 0.08 }
    );
    grid.querySelectorAll('[data-animate]').forEach(el => observer.observe(el));
    return () => observer.disconnect();
  }, [programs]);

  useEffect(() => {
    if (!modal) return;
    const onKey = e => { if (e.key === 'Escape') setModal(null); };
    window.addEventListener('keydown', onKey);
    return () => window.removeEventListener('keydown', onKey);
  }, [modal]);

  async function submitRegistration(e) {
    e.preventDefault();
    if (!form.name || !form.email) return;
    setFormState('loading');
    const token = await getRecaptchaToken('register');
    try {
      const res = await fetch(`${API_BASE}/programs/${modal.id}/register`, {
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

  function openModal(prog) {
    loadRecaptcha();
    setModal(prog);
    setForm({ name: '', email: '', phone: '', message: '' });
    setFormState('idle');
  }

  if (programs.length === 0) return null;

  return (
    <section className="section programs-section">
      <div className="container">
        {(settings.title || settings.description) && (
          <div className="section-header">
            {settings.title && <h2 className="section-title">{settings.title}</h2>}
            {settings.description && <p className="section-desc">{settings.description}</p>}
          </div>
        )}

        <div className="prog-view-toggle">
          <button className={`pvt-btn${view === 'list' ? ' active' : ''}`} onClick={() => setView('list')} aria-label="Lista nézet">
            <svg viewBox="0 0 20 20" fill="currentColor" width="16" height="16"><path fill-rule="evenodd" d="M3 4a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zm0 4a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zm0 4a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zm0 4a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1z" clip-rule="evenodd"/></svg>
            Lista
          </button>
          <button className={`pvt-btn${view === 'calendar' ? ' active' : ''}`} onClick={() => setView('calendar')} aria-label="Naptár nézet">
            <svg viewBox="0 0 20 20" fill="currentColor" width="16" height="16"><path fill-rule="evenodd" d="M6 2a1 1 0 00-1 1v1H4a2 2 0 00-2 2v10a2 2 0 002 2h12a2 2 0 002-2V6a2 2 0 00-2-2h-1V3a1 1 0 10-2 0v1H7V3a1 1 0 00-1-1zm0 5a1 1 0 000 2h8a1 1 0 100-2H6z" clip-rule="evenodd"/></svg>
            Naptár
          </button>
        </div>

        {view === 'calendar' ? (
          <CalendarView programs={programs} onOpenModal={openModal} />
        ) : (
        <div className="programs-grid" ref={gridRef}>
          {programs.map((prog, i) => {
            const c = COLOR_MAP[prog.color] || COLOR_MAP.green;
            const allDetails = prog.details ? prog.details.split('\n').filter(Boolean) : [];
            const details = allDetails.slice(0, 2);
            const hasMoreDetails = allDetails.length > details.length;
            const { text: descText, truncated: descTruncated } = truncate(prog.description, DESC_LIMIT);
            const showMore = descTruncated || hasMoreDetails;
            const dateStr = formatDate(prog.date_start);
            const dateEnd = prog.date_end && prog.date_end !== prog.date_start ? formatDate(prog.date_end) : null;
            const timeStr = formatTime(prog.time_start);
            return (
              <div
                key={prog.id}
                className="program-card-new"
                data-animate
                style={{ '--c-border': c.border, '--c-bg': c.bg, animationDelay: `${i * 80}ms` }}
              >
                {prog.image_url && (
                  <div className="pcn-image">
                    <img src={resolveImageUrl(prog.image_url)} alt={prog.title} loading="lazy" />
                  </div>
                )}
                <div className="pcn-body">
                  <div className="pcn-meta">
                    {dateStr && <span className="pcn-date">{dateStr}{timeStr ? `, ${timeStr}` : ''}{dateEnd ? ` – ${dateEnd}` : ''}</span>}
                    {prog.location && <span className="pcn-location">📍 {prog.location}</span>}
                  </div>
                  <h3 className="pcn-title">{prog.title}</h3>
                  {descText && <p className="pcn-desc">{descText}</p>}
                  {details.length > 0 && (
                    <ul className="pcn-details">
                      {details.map((d, j) => (
                        <li key={j} style={{ '--dot': c.border }}>{d}</li>
                      ))}
                    </ul>
                  )}
                  {showMore && prog.slug && (
                    <a
                      href={`/programok/${prog.slug}/`}
                      target="_blank"
                      rel="noopener noreferrer"
                      className="pcn-more-link"
                      style={{ color: c.tag }}
                    >
                      Bővebben →
                    </a>
                  )}
                  <div className="pcn-footer">
                    {prog.price && <span className="pcn-price" style={{ color: c.tag }}>{prog.price}</span>}
                    {Number(prog.registration_open) ? (
                      <button
                        className="pcn-btn"
                        style={{ background: c.btn }}
                        onMouseEnter={loadRecaptcha}
                        onClick={() => openModal(prog)}
                      >
                        Jelentkezés
                      </button>
                    ) : (
                      <span className="pcn-closed">Jelentkezés lezárva</span>
                    )}
                  </div>
                </div>
              </div>
            );
          })}
        </div>
        )}
      </div>

      {modal && (
        <div className="reg-overlay" onClick={() => setModal(null)}>
          <div className="reg-modal" onClick={e => e.stopPropagation()}>
            <button className="reg-modal-close" onClick={() => setModal(null)} aria-label="Bezárás">×</button>
            <h2 className="reg-modal-title">Jelentkezés</h2>
            <p className="reg-modal-prog">{modal.title}</p>

            {formState === 'success' ? (
              <div className="reg-success">
                <div className="reg-success-icon">✓</div>
                <h3>Sikeres jelentkezés!</h3>
                <p>Köszönjük, hamarosan felvesszük veled a kapcsolatot.</p>
                <button className="pcn-btn" style={{ background: '#2ec47a', marginTop: '16px' }} onClick={() => setModal(null)}>Bezárás</button>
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
                  style={{ background: COLOR_MAP[modal.color]?.btn || '#2ec47a', width: '100%' }}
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
    </section>
  );
}

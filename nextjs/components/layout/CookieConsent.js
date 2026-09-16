'use client';

import { useState, useEffect } from 'react';
import Link from 'next/link';

export default function CookieConsent() {
  const [visible, setVisible] = useState(false);
  const [showDetails, setShowDetails] = useState(false);
  const [prefs, setPrefs] = useState({ analytics: false, recaptcha: true });

  useEffect(() => {
    if (!localStorage.getItem('cookie_consent')) setVisible(true);
  }, []);

  function acceptAll() {
    localStorage.setItem('cookie_consent', JSON.stringify({ analytics: true, recaptcha: true }));
    setVisible(false);
  }

  function rejectAll() {
    localStorage.setItem('cookie_consent', JSON.stringify({ analytics: false, recaptcha: false }));
    setVisible(false);
  }

  function savePrefs() {
    localStorage.setItem('cookie_consent', JSON.stringify(prefs));
    setVisible(false);
  }

  if (!visible) return null;

  return (
    <div role="dialog" aria-label="Sütik kezelése" style={{
      position: 'fixed', bottom: 0, left: 0, right: 0, zIndex: 99999,
      background: '#1a2744', color: '#fff',
      padding: '20px 24px',
      boxShadow: '0 -4px 24px rgba(0,0,0,0.22)',
    }}>
      {!showDetails ? (
        <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', gap: '16px', flexWrap: 'wrap' }}>
          <p style={{ margin: 0, fontSize: '0.88rem', lineHeight: 1.6, flex: '1 1 300px' }}>
            Weboldalunk sütiket (cookie) használ a jobb felhasználói élmény érdekében.{' '}
            <Link href="/adatvedelmi-nyilatkozat" style={{ color: '#60a5fa', textDecoration: 'underline' }}>
              Adatvédelmi nyilatkozat
            </Link>
          </p>
          <div style={{ display: 'flex', gap: '10px', flexShrink: 0, flexWrap: 'wrap' }}>
            <button onClick={() => setShowDetails(true)} style={btnStyle('transparent', '1px solid rgba(255,255,255,0.3)')}>
              Beállítások
            </button>
            <button onClick={rejectAll} style={btnStyle('transparent', '1px solid rgba(255,255,255,0.3)')}>
              Elutasítom
            </button>
            <button onClick={acceptAll} style={btnStyle('#2563eb', 'none')}>
              Elfogadom
            </button>
          </div>
        </div>
      ) : (
        <div style={{ maxWidth: '600px', margin: '0 auto' }}>
          <h3 style={{ margin: '0 0 16px', fontSize: '1rem', fontWeight: 700 }}>Süti beállítások</h3>
          <div style={{ display: 'flex', flexDirection: 'column', gap: '12px', marginBottom: '20px' }}>
            <label style={toggleRowStyle}>
              <span>
                <strong>Szükséges sütik</strong>
                <span style={{ display: 'block', fontSize: '0.8rem', opacity: 0.7 }}>A weboldal működéséhez elengedhetetlenek.</span>
              </span>
              <input type="checkbox" checked disabled style={{ accentColor: '#2563eb' }} />
            </label>
            <label style={toggleRowStyle}>
              <span>
                <strong>Google reCAPTCHA</strong>
                <span style={{ display: 'block', fontSize: '0.8rem', opacity: 0.7 }}>Spam védelem az űrlapokon.</span>
              </span>
              <input type="checkbox" checked={prefs.recaptcha}
                onChange={e => setPrefs(p => ({ ...p, recaptcha: e.target.checked }))}
                style={{ accentColor: '#2563eb', width: '18px', height: '18px' }} />
            </label>
            <label style={toggleRowStyle}>
              <span>
                <strong>Analitikai sütik</strong>
                <span style={{ display: 'block', fontSize: '0.8rem', opacity: 0.7 }}>Segítenek megérteni a látogatói viselkedést.</span>
              </span>
              <input type="checkbox" checked={prefs.analytics}
                onChange={e => setPrefs(p => ({ ...p, analytics: e.target.checked }))}
                style={{ accentColor: '#2563eb', width: '18px', height: '18px' }} />
            </label>
          </div>
          <div style={{ display: 'flex', gap: '10px', justifyContent: 'flex-end', flexWrap: 'wrap' }}>
            <button onClick={() => setShowDetails(false)} style={btnStyle('transparent', '1px solid rgba(255,255,255,0.3)')}>
              Vissza
            </button>
            <button onClick={savePrefs} style={btnStyle('#2563eb', 'none')}>
              Mentés
            </button>
          </div>
        </div>
      )}
    </div>
  );
}

function btnStyle(bg, border) {
  return {
    padding: '8px 18px', borderRadius: '8px', border,
    background: bg, color: '#fff', fontWeight: 700, fontSize: '0.85rem',
    cursor: 'pointer', fontFamily: 'inherit',
  };
}

const toggleRowStyle = {
  display: 'flex', justifyContent: 'space-between', alignItems: 'center',
  padding: '12px 0', borderBottom: '1px solid rgba(255,255,255,0.1)', cursor: 'pointer',
};

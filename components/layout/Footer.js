'use client';

import { useState } from 'react';
import Link from 'next/link';
import { getRecaptchaToken } from '../../lib/recaptcha';

function resolveImageUrl(url) {
  if (!url) return '';
  if (url.startsWith('http')) return url;
  return (process.env.NEXT_PUBLIC_STATIC_BASE || '') + url;
}

const API_BASE = process.env.NEXT_PUBLIC_API_BASE || '/api';

const PLACEHOLDER_NAV = [
  { label: 'Rólunk', url: '/rolunk' },
  { label: 'Programok', url: '/programok' },
  { label: 'Hírek', url: '/hirek' },
  { label: 'Galéria', url: '/galeria' },
  { label: 'Kapcsolat', url: '/kapcsolat' },
];

export default function Footer({ settings = {}, nav = [] }) {
  const navLinks = Array.isArray(nav) ? nav : [];

  const pageLinks = navLinks.filter(item => !Number(item.is_button));
  const displayLinks = pageLinks.length > 0 ? pageLinks : PLACEHOLDER_NAV;

  const importantLinks = [
    { label: 'Horváth Zoli naplója', url: '/horvath-zoli-naploja' },
    { label: 'Beszámolók', url: '/beszamolok' },
    { label: 'Adatvédelmi nyilatkozat', url: '/adatvedelmi-nyilatkozat' },
    { label: 'Impresszum', url: '/impresszum' },
  ];

  const socialLinks = [
    { label: 'Facebook', url: settings.facebook_url || 'https://www.facebook.com' },
    { label: 'YouTube', url: settings.youtube_url || 'https://www.youtube.com' },
  ];

  const copyrightText = settings.copyright_text || `© ${new Date().getFullYear()} Mint a többi ember Alapítvány. Minden jog fenntartva.`;

  const [nlEmail, setNlEmail] = useState('');
  const [nlName, setNlName] = useState('');
  const [nlStatus, setNlStatus] = useState(null);
  const [nlLoading, setNlLoading] = useState(false);

  async function handleNewsletterSubmit(e) {
    e.preventDefault();
    setNlStatus(null);
    if (!nlEmail) { setNlStatus({ ok: false, msg: 'Kérjük add meg az e-mail címed!' }); return; }
    setNlLoading(true);
    try {
      const token = await getRecaptchaToken('newsletter');
      const res = await fetch(`${API_BASE}/newsletter`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ email: nlEmail, name: nlName, recaptcha_token: token }),
      });
      const data = await res.json();
      if (res.ok && data.success) {
        setNlStatus({ ok: true, msg: data.message || 'Sikeres feliratkozás!' });
        setNlEmail('');
        setNlName('');
      } else {
        setNlStatus({ ok: false, msg: data.error || 'Hiba történt, próbáld újra!' });
      }
    } catch {
      setNlStatus({ ok: false, msg: 'Hiba történt, próbáld újra!' });
    }
    setNlLoading(false);
  }

  return (
    <footer className="footer">
      <div className="footer-rainbow" />
      <div className="container">
        <div className="footer-grid">
          <div>
            <Link href="/" className="nav-logo">
              <div className="logo-icon">
                {settings.logo_url ? (
                  <img src={resolveImageUrl(settings.logo_url)} alt={settings.site_name || 'Logo'} width="200" height="60" style={{ width: 'auto', height: '60px', maxWidth: '200px' }} />
                ) : settings.logo_svg ? (
                  <span dangerouslySetInnerHTML={{ __html: settings.logo_svg }} />
                ) : (
                  <svg viewBox="0 0 48 48" fill="none"><circle cx="24" cy="24" r="20" fill="#4a7de6"/><circle cx="24" cy="24" r="14" fill="#ff8c42"/><circle cx="24" cy="24" r="8" fill="#43b581"/><circle cx="36" cy="36" r="4" fill="#9b6dff"/></svg>
                )}
              </div>
              <span className="logo-text">Mint a többi ember<span className="logo-sub">Alapítvány</span></span>
            </Link>
            <p className="footer-desc">{settings.footer_text || 'Minden segítség esély. Támogass bennünket!'}</p>
            <div className="footer-tax">
              <p className="footer-tax-title">Kérjük adja nekünk adója 1%-át!</p>
              <p className="footer-tax-name">Mint a többi ember Alapítvány</p>
              <p className="footer-tax-adoszam">Adószám: 18711516-1-13</p>
            </div>
          </div>
          <div className="footer-links-group">
            <h3 className="footer-col-title">Oldalak</h3>
            <ul>
              {displayLinks.map((item, i) => (
                <li key={i}><Link href={item.url}>{item.label}</Link></li>
              ))}
            </ul>
          </div>
          <div className="footer-links-group">
            <h3 className="footer-col-title">Fontos linkek</h3>
            <ul>
              {importantLinks.map((item, i) => (
                <li key={i}><a href={item.url}>{item.label}</a></li>
              ))}
            </ul>
          </div>
          <div className="footer-links-group">
            <h3 className="footer-col-title">Hírlevél</h3>
            <p className="footer-nl-desc">Iratkozz fel hírlevelünkre, és elsőként értesülj a legújabb programjainkról, híreinkről!</p>
            <form className="footer-nl-form" onSubmit={handleNewsletterSubmit}>
              <input
                type="text"
                placeholder="Neved (opcionális)"
                value={nlName}
                onChange={e => setNlName(e.target.value)}
                className="footer-nl-input"
                disabled={nlLoading}
              />
              <input
                type="email"
                placeholder="E-mail címed"
                value={nlEmail}
                onChange={e => setNlEmail(e.target.value)}
                className="footer-nl-input"
                required
                disabled={nlLoading}
              />
              <button type="submit" className="footer-nl-btn" disabled={nlLoading}>
                {nlLoading ? 'Folyamatban...' : 'Feliratkozom'}
              </button>
            </form>
            {nlStatus && (
              <p className={`footer-nl-msg ${nlStatus.ok ? 'footer-nl-ok' : 'footer-nl-err'}`}>
                {nlStatus.msg}
              </p>
            )}
            <div className="footer-social-links" style={{ marginTop: '20px' }}>
              {socialLinks.filter(s => s.url).map((item, i) => (
                <a key={i} href={item.url} target="_blank" rel="noopener">{item.label}</a>
              ))}
            </div>
          </div>
        </div>
        <div className="footer-bottom">
          <p className="footer-copyright" dangerouslySetInnerHTML={{ __html: copyrightText }} />
        </div>
      </div>
    </footer>
  );
}

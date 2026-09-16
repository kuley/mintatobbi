'use client';

import { useState, useEffect } from 'react';
import Link from 'next/link';

function resolveImageUrl(url) {
  if (!url) return '';
  if (url.startsWith('http')) return url;
  return (process.env.NEXT_PUBLIC_STATIC_BASE || '') + url;
}

const defaultLogoSvg = (
  <svg viewBox="0 0 44 44" fill="none" xmlns="http://www.w3.org/2000/svg">
    <circle cx="22" cy="22" r="20" fill="#3061c7" opacity="0.15" />
    <circle cx="22" cy="22" r="14" fill="#3061c7" opacity="0.3" />
    <circle cx="22" cy="22" r="8" fill="#3061c7" />
    <path d="M18 22l2.5 2.5L27 18" stroke="#fff" strokeWidth="2.5" strokeLinecap="round" strokeLinejoin="round" />
  </svg>
);

export default function Navbar({ settings = {}, nav = [] }) {
  const [scrolled, setScrolled] = useState(false);
  const [mobileOpen, setMobileOpen] = useState(false);

  useEffect(() => {
    const handleScroll = () => {
      setScrolled(window.scrollY > 20);
    };
    window.addEventListener('scroll', handleScroll, { passive: true });
    handleScroll();
    return () => window.removeEventListener('scroll', handleScroll);
  }, []);

  // Close mobile menu on route change or resize
  useEffect(() => {
    const handleResize = () => {
      if (window.innerWidth > 768) {
        setMobileOpen(false);
      }
    };
    window.addEventListener('resize', handleResize, { passive: true });
    return () => window.removeEventListener('resize', handleResize);
  }, []);

  const navLinks = Array.isArray(nav) ? nav : nav.links || [];

  return (
    <nav className={`navbar${scrolled ? ' scrolled' : ''}`}>
      <div className="container">
        <div className="nav-container">
          <Link href="/" className="nav-logo">
            <div className="logo-icon">
              {settings.logo_url ? (
                <img src={resolveImageUrl(settings.logo_url)} alt={settings.site_name || 'Logo'} width="200" height="60" style={{ width: 'auto', height: '60px', maxWidth: '200px' }} />
              ) : settings.logo_svg ? (
                <div dangerouslySetInnerHTML={{ __html: settings.logo_svg }} />
              ) : (
                defaultLogoSvg
              )}
            </div>
            <div className="logo-text">
              {settings.site_name || 'Mint a többi ember'}
              <span className="logo-sub">
                {settings.site_subtitle || 'Alapítvány'}
              </span>
            </div>
          </Link>

          <div className={`nav-links${mobileOpen ? ' open' : ''}`}>
            {navLinks.map((item, i) => (
              <Link
                key={item.slug || item.url || i}
                href={item.url || `/${item.slug}`}
                className={item.css_class || undefined}
                onClick={() => setMobileOpen(false)}
              >
                {item.label || item.title}
              </Link>
            ))}
            {settings.cta_text && (
              <Link
                href={settings.cta_url || '/tamogatas'}
                className="nav-btn"
                onClick={() => setMobileOpen(false)}
              >
                {settings.cta_text}
              </Link>
            )}
          </div>

          <Link href="/kereses/" className="nav-search-btn" aria-label="Keresés" onClick={() => setMobileOpen(false)}>
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5" strokeLinecap="round" strokeLinejoin="round">
              <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
            </svg>
          </Link>

          <button
            className={`nav-toggle${mobileOpen ? ' active' : ''}`}
            onClick={() => setMobileOpen((prev) => !prev)}
            aria-label="Menü megnyitása"
            aria-expanded={mobileOpen}
          >
            <span />
            <span />
            <span />
          </button>
        </div>
      </div>
    </nav>
  );
}

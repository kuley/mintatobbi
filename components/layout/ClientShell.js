'use client';

import { useState, useEffect, useCallback } from 'react';
import { usePathname } from 'next/navigation';
import FloatingShapes from './FloatingShapes';
import Navbar from './Navbar';
import Footer from './Footer';
import CookieConsent from './CookieConsent';

const API_BASE = process.env.NEXT_PUBLIC_API_URL || '/api';

const DEFAULT_SETTINGS = {
  footer_text: 'Minden segítség esély — támogass bennünket!',
  copyright_text: `© ${new Date().getFullYear()} Mint a többi ember Alapítvány. Minden jog fenntartva.`,
};

export default function ClientShell({ children }) {
  const [settings, setSettings] = useState(DEFAULT_SETTINGS);
  const [nav, setNav] = useState([]);
  const [showScrollTop, setShowScrollTop] = useState(false);
  const pathname = usePathname();

  useEffect(() => {
    Promise.all([
      fetch(`${API_BASE}/settings`, { cache: 'force-cache' }).then(r => r.json()).catch(() => ({})),
      fetch(`${API_BASE}/nav`, { cache: 'force-cache' }).then(r => r.json()).catch(() => []),
    ]).then(([s, n]) => {
      setSettings(s);
      setNav(n);
    });
  }, []);

  // Oldal tetejére ugrás route-váltáskor
  useEffect(() => {
    window.scrollTo({ top: 0, behavior: 'instant' });
  }, [pathname]);

  // Vissza a tetejére gomb megjelenítése
  useEffect(() => {
    const onScroll = () => setShowScrollTop(window.scrollY > 400);
    window.addEventListener('scroll', onScroll, { passive: true });
    return () => window.removeEventListener('scroll', onScroll);
  }, []);

  const scrollToTop = useCallback(() => {
    window.scrollTo({ top: 0, behavior: 'smooth' });
  }, []);

  return (
    <>
      <FloatingShapes />
      <Navbar settings={settings} nav={nav} />
      <main id="main-content">{children}</main>
      <Footer settings={settings} nav={nav} />
      <CookieConsent />
      <button
        className={'scroll-top-btn' + (showScrollTop ? ' visible' : '')}
        onClick={scrollToTop}
        aria-label="Vissza az oldal tetejére"
      >
        <svg viewBox="0 0 20 20" fill="currentColor" width="20" height="20">
          <path fillRule="evenodd" d="M14.707 12.707a1 1 0 01-1.414 0L10 9.414l-3.293 3.293a1 1 0 01-1.414-1.414l4-4a1 1 0 011.414 0l4 4a1 1 0 010 1.414z" clipRule="evenodd" />
        </svg>
      </button>
    </>
  );
}

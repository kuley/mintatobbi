'use client';

import { useEffect, useRef, useState } from 'react';
function parseRainbow(text) {
  if (!text) return text;
  const parts = text.split(/\{\{rainbow:(.*?)\}\}/);
  return parts.map((part, i) =>
    i % 2 === 1 ? <span key={i} className="text-rainbow">{part}</span> : part
  );
}

function resolveImageUrl(url) {
  if (!url) return null;
  if (url.startsWith('http')) return url;
  return (process.env.NEXT_PUBLIC_STATIC_BASE || '') + url;
}

export default function HeroSection({ section }) {
  const { settings = {}, blocks = [] } = section;
  const heroRef = useRef(null);
  const bgImage = resolveImageUrl(settings.bg_image);
  const [bgLoaded, setBgLoaded] = useState(!bgImage);

  useEffect(() => {
    if (!bgImage) return;
    const img = new Image();
    img.onload = () => setBgLoaded(true);
    img.src = bgImage;
  }, [bgImage]);

  const buttons = blocks.filter(b => b.block_type === 'button');
  const stats = blocks.filter(b => b.block_type === 'stat');
  const quoteBlock = blocks.find(b => b.block_type === 'quote');

  // Counter animation
  useEffect(() => {
    const counters = heroRef.current?.querySelectorAll('[data-target]');
    if (!counters || counters.length === 0) return;

    const animateCounter = (el) => {
      const target = parseInt(el.getAttribute('data-target'), 10);
      const duration = 2000;
      const start = performance.now();

      const step = (now) => {
        const elapsed = now - start;
        const progress = Math.min(elapsed / duration, 1);
        const eased = 1 - Math.pow(1 - progress, 3);
        el.textContent = Math.round(target * eased);
        if (progress < 1) requestAnimationFrame(step);
      };

      requestAnimationFrame(step);
    };

    const observer = new IntersectionObserver(
      (entries) => {
        entries.forEach((entry) => {
          if (entry.isIntersecting) {
            animateCounter(entry.target);
            observer.unobserve(entry.target);
          }
        });
      },
      { threshold: 0.5 }
    );

    counters.forEach((counter) => observer.observe(counter));
    return () => observer.disconnect();
  }, []);

  return (
    <section
      className={`hero${bgImage && bgLoaded ? ' hero-has-bg' : ''}`}
      ref={heroRef}
      style={bgImage && bgLoaded ? { backgroundImage: `url(${bgImage})` } : undefined}
    >
      {!(bgImage && bgLoaded) && (
        <div className="hero-bg">
          <div className="hero-blob hero-blob-1" />
          <div className="hero-blob hero-blob-2" />
          <div className="hero-blob hero-blob-3" />
          <div className="hero-blob hero-blob-4" />
          <div className="hero-blob hero-blob-5" />
        </div>
      )}
      {bgImage && bgLoaded && <div className="hero-overlay" />}

      <div className="container hero-container">
        <div className="hero-content">
          {settings.title && (
            <h1 className="hero-title">{parseRainbow(settings.title)}</h1>
          )}

          {settings.subtitle && (
            <p className="hero-subtitle">{settings.subtitle}</p>
          )}

          {buttons.length > 0 && (
            <div className="hero-actions">
              {buttons.map((btn) => (
                <a
                  key={btn.id}
                  href={btn.content?.url || '#'}
                  className={`btn btn-${btn.content?.variant || 'primary'}`}
                >
                  {btn.content?.text || 'Gomb'}
                </a>
              ))}
            </div>
          )}

          {stats.length > 0 && (
            <div className="hero-stats">
              {stats.map((stat) => (
                <div key={stat.id} className={`stat stat-${stat.content?.color || 'blue'}`}>
                  <span
                    className="stat-number"
                    data-target={stat.content?.number || 0}
                  >
                    0
                  </span>
                  <span className="stat-label">{stat.content?.label || ''}</span>
                </div>
              ))}
            </div>
          )}
        </div>

        <div className="hero-visual">
          {(quoteBlock || settings.quote_text) && (
            <div className="hero-card">
              <div className="hero-card-rainbow" />
              <blockquote className="hero-quote">
                <p>{quoteBlock?.content?.text || settings.quote_text || ''}</p>
                {((quoteBlock?.content?.author) || settings.quote_author) && (
                  <cite>{quoteBlock?.content?.author || settings.quote_author}</cite>
                )}
              </blockquote>
            </div>
          )}
          <a href="https://eta-szov.hu/" target="_blank" rel="noopener noreferrer" className="hero-partner-badge">
            <span className="hero-partner-label">Alapítványunk az ÉTA Szövetség tagja</span>
            <img src="/eta-logo.webp" alt="ÉTA — Értelmi Fogyatékossággal Élők és Segítőik Országos Érdekvédelmi Szövetsége" className="hero-partner-logo" width="84" height="104" />
          </a>
        </div>
      </div>
    </section>
  );
}

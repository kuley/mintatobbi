'use client';

import { useEffect, useRef, useState } from 'react';

const API_BASE = process.env.NEXT_PUBLIC_API_URL || '/api';

export default function SupportSection({ section }) {
  const { settings = {} } = section;
  const [globalSettings, setGlobalSettings] = useState({});

  useEffect(() => {
    fetch(`${API_BASE}/settings`, { cache: 'force-cache' })
      .then(r => r.json())
      .then(s => setGlobalSettings(s))
      .catch(() => {});
  }, []);
  const cardRef = useRef(null);

  useEffect(() => {
    const card = cardRef.current;
    if (!card) return;

    const observer = new IntersectionObserver(
      (entries) => {
        entries.forEach((entry) => {
          if (entry.isIntersecting) {
            entry.target.classList.add('visible');
            observer.unobserve(entry.target);
          }
        });
      },
      { threshold: 0.15 }
    );

    observer.observe(card);
    return () => observer.disconnect();
  }, []);

  return (
    <section className="section support">
      <div className="container">
        <div className="support-card" ref={cardRef} data-animate>
          <div className="support-rainbow" />

          <div className="support-content">
            <h2>{settings.title || ''}</h2>
            <p>{settings.description || ''}</p>
            <div className="support-actions">
              {settings.cta_text && (
                <a href={settings.cta_url || '#'} className="btn btn-white">
                  {settings.cta_text}
                </a>
              )}
              {settings.cta2_text && (
                <a href={settings.cta2_url || '#'} className="btn btn-ghost">
                  {settings.cta2_text}
                </a>
              )}
              {globalSettings.paypal_url && (
                <a
                  href={globalSettings.paypal_url}
                  target="_blank"
                  rel="noopener noreferrer"
                  className="btn btn-paypal"
                  aria-label="Adományozás PayPal-lal"
                >
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <path d="M7.076 21.337H2.47a.641.641 0 0 1-.633-.74L4.944.901C5.026.382 5.474 0 5.998 0h7.46c2.57 0 4.578.543 5.69 1.81 1.01 1.15 1.304 2.42 1.012 4.287-.023.143-.047.288-.077.437-.983 5.05-4.349 6.797-8.647 6.797h-2.19c-.524 0-.968.382-1.05.9l-1.12 7.106zm14.146-14.42a3.35 3.35 0 0 0-.607-.541c-.013.076-.026.175-.041.254-.59 3.025-2.566 4.643-5.813 4.643H12.56c-.524 0-.968.382-1.05.9l-1.12 7.106-.318 2.02a.641.641 0 0 0 .634.741h4.113c.524 0 .967-.382 1.05-.9l.437-2.77.028-.152.754-4.778.049-.267c.083-.518.526-.9 1.05-.9h.664c3.024 0 5.392-1.23 6.084-4.785.29-1.487.14-2.728-.713-3.571z"/>
                  </svg>
                  Adományozás PayPal-lal
                </a>
              )}
            </div>
          </div>

          <div className="support-visual">
            <div className="support-hearts">
              <svg viewBox="0 0 200 200" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M100 180s-65-45-80-80c-10-25 5-50 30-50 20 0 35 15 50 35 15-20 30-35 50-35 25 0 40 25 30 50-15 35-80 80-80 80z" fill="rgba(255,255,255,0.15)" />
                <path d="M60 80s-20-15-15-35c5-15 20-10 25 0 5-10 20-15 25 0 5 20-15 35-15 35z" fill="rgba(255,255,255,0.2)" />
                <path d="M140 100s-15-12-12-28c4-12 16-8 20 0 4-8 16-12 20 0 4 16-12 28-12 28z" fill="rgba(255,255,255,0.1)" />
              </svg>
            </div>
          </div>
        </div>
      </div>
    </section>
  );
}

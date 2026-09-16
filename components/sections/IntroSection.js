'use client';

import { useEffect, useRef } from 'react';

function parseRainbow(text) {
  if (!text) return text;
  const parts = text.split(/\{\{rainbow:(.*?)\}\}/);
  return parts.map((part, i) =>
    i % 2 === 1 ? <span key={i} className="text-rainbow">{part}</span> : part
  );
}

export default function IntroSection({ section }) {
  const { settings = {}, blocks = [] } = section;
  const cards = blocks.filter(b => b.block_type === 'card');
  const gridRef = useRef(null);

  useEffect(() => {
    const grid = gridRef.current;
    if (!grid) return;

    const items = grid.querySelectorAll('[data-animate]');
    if (items.length === 0) return;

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

    items.forEach((item) => observer.observe(item));
    return () => observer.disconnect();
  }, []);

  return (
    <section className="section">
      <div className="container">
        <div className="section-header">
          {settings.title && (
            <h2 className="section-title">{parseRainbow(settings.title)}</h2>
          )}
          {settings.description && (
            <p className="section-desc">{settings.description}</p>
          )}
        </div>

        {cards.length > 0 && (
          <div className="about-grid" ref={gridRef}>
            {cards.map((card) => (
              <div
                key={card.id}
                className={`about-card card-${card.content?.color || 'blue'}`}
                data-animate
              >
                {card.content?.icon_svg && (
                  <div className={`about-icon-wrap icon-${card.content?.color || 'blue'}`}>
                    <div dangerouslySetInnerHTML={{ __html: card.content.icon_svg }} />
                  </div>
                )}
                <h3>{card.content?.title || ''}</h3>
                <p>{card.content?.text || ''}</p>
              </div>
            ))}
          </div>
        )}

        {settings.cta_text && (
          <div className="section-cta">
            <a href={settings.cta_url || '#'} className="btn btn-primary">
              {settings.cta_text}
            </a>
          </div>
        )}
      </div>
    </section>
  );
}

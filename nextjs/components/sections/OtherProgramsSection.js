'use client';

import { useEffect, useRef } from 'react';

export default function OtherProgramsSection({ section }) {
  const { settings = {}, blocks = [] } = section;
  const cards = blocks.filter(b => b.block_type === 'prog-card');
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
    <section className="section other-programs">
      <div className="container">
        <div className="section-header">
          {settings.title && (
            <h2 className="section-title">{settings.title}</h2>
          )}
          {settings.description && (
            <p className="section-desc">{settings.description}</p>
          )}
        </div>

        {cards.length > 0 && (
          <div className="prog-full-grid" ref={gridRef}>
            {cards.map((card) => (
              <div
                key={card.id}
                className={`prog-full-card prog-${card.content?.color || 'blue'}`}
                data-animate
              >
                {card.content?.icon_svg && (
                  <div className="prog-full-icon">
                    <div dangerouslySetInnerHTML={{ __html: card.content.icon_svg }} />
                  </div>
                )}
                <h3>{card.content?.title || ''}</h3>
                <p>{card.content?.text || ''}</p>
                {card.content?.details && Array.isArray(card.content.details) && (
                  <ul className="prog-details">
                    {card.content.details.map((detail, idx) => (
                      <li key={idx}>{detail}</li>
                    ))}
                  </ul>
                )}
              </div>
            ))}
          </div>
        )}
      </div>
    </section>
  );
}

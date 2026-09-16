'use client';

import { useEffect, useRef } from 'react';

export default function MissionSection({ section }) {
  const { settings = {}, blocks = [] } = section;
  const values = blocks.filter(b => b.block_type === 'value');
  const gridRef = useRef(null);

  useEffect(() => {
    const grid = gridRef.current;
    if (!grid) return;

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

    observer.observe(grid);
    return () => observer.disconnect();
  }, []);

  return (
    <section className="section mission">
      <div className="container">
        <div className="mission-grid" ref={gridRef} data-animate>
          <div className="mission-content">
            <h2 className="section-title">{settings.title || ''}</h2>
            {settings.description && (
              <p className="mission-text">{settings.description}</p>
            )}

            {values.length > 0 && (
              <div className="mission-values">
                {values.map((value) => (
                  <div key={value.id} className="value-item">
                    <span className={`value-dot dot-${value.content?.color || 'blue'}`} />
                    <div>
                      <strong>{value.content?.title || ''}</strong>
                      <p>{value.content?.text || ''}</p>
                    </div>
                  </div>
                ))}
              </div>
            )}
          </div>

          <div className="mission-visual">
            <div className="mission-card-stack">
              <div className="mission-float-card mfc-blue">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
                  <path d="M22 11.08V12a10 10 0 11-5.93-9.14" />
                  <polyline points="22 4 12 14.01 9 11.01" />
                </svg>
                Bizalom
              </div>
              <div className="mission-float-card mfc-orange">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
                  <path d="M20.84 4.61a5.5 5.5 0 00-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 00-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 000-7.78z" />
                </svg>
                Szeretet
              </div>
              <div className="mission-float-card mfc-green">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
                  <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2" />
                </svg>
                Fejlődés
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>
  );
}

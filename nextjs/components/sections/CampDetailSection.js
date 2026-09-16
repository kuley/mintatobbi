'use client';

import { useEffect, useRef } from 'react';

export default function CampDetailSection({ section }) {
  const { settings = {}, blocks = [] } = section;
  const cardRef = useRef(null);

  const badges = blocks.filter(b => b.block_type === 'badge');
  const features = blocks.filter(b => b.block_type === 'feature');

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
    <section className="section camp-detail">
      <div className="container">
        <div className="camp-card" ref={cardRef} data-animate>
          <div className="camp-visual">
            <div className="camp-shapes">
              <div className="camp-circle cc-1" />
              <div className="camp-circle cc-2" />
              <div className="camp-circle cc-3" />
              {settings.icon_svg && (
                <div
                  className="camp-icon-big"
                  dangerouslySetInnerHTML={{ __html: settings.icon_svg }}
                />
              )}
            </div>
          </div>

          <div className="camp-content">
            {badges.length > 0 && (
              <div className="camp-badges">
                {badges.map((badge) => (
                  <span
                    key={badge.id}
                    className={`camp-badge cb-${badge.content?.color || 'green'}`}
                  >
                    {badge.content?.text || ''}
                  </span>
                ))}
              </div>
            )}

            <h2>{settings.title || ''}</h2>

            {settings.lead && (
              <p className="camp-lead">{settings.lead}</p>
            )}

            {settings.description && (
              <p>{settings.description}</p>
            )}

            {features.length > 0 && (
              <div className="camp-features">
                {features.map((feat) => (
                  <div key={feat.id} className={`camp-feat cf-${feat.content?.color || 'green'}`}>
                    {feat.content?.icon_svg && (
                      <div dangerouslySetInnerHTML={{ __html: feat.content.icon_svg }} />
                    )}
                    <div>
                      <strong>{feat.content?.title || ''}</strong>
                      <span>{feat.content?.text || ''}</span>
                    </div>
                  </div>
                ))}
              </div>
            )}

            <div className="camp-actions">
              {settings.cta_text && (
                <a href={settings.cta_url || '#'} className="btn btn-green">
                  {settings.cta_text}
                </a>
              )}
              {settings.cta2_text && (
                <a href={settings.cta2_url || '#'} className="btn btn-outline">
                  {settings.cta2_text}
                </a>
              )}
            </div>
          </div>
        </div>
      </div>
    </section>
  );
}

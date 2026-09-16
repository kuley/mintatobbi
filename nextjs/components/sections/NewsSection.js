'use client';

import { useEffect, useRef, useState } from 'react';
import { fetchNews } from '../../lib/api';

export default function NewsSection({ section }) {
  const { settings = {} } = section;
  const [news, setNews] = useState([]);
  const [loading, setLoading] = useState(true);
  const gridRef = useRef(null);

  useEffect(() => {
    async function loadNews() {
      try {
        const data = await fetchNews(settings.limit || 3);
        setNews(Array.isArray(data) ? data : []);
      } catch {
        setNews([]);
      } finally {
        setLoading(false);
      }
    }
    loadNews();
  }, [settings.limit]);

  useEffect(() => {
    const grid = gridRef.current;
    if (!grid || loading || news.length === 0) return;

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
  }, [loading, news]);

  return (
    <section className="section">
      <div className="container">
        <div className="section-header">
          {settings.title && (
            <h2 className="section-title">{settings.title}</h2>
          )}
          {settings.description && (
            <p className="section-desc">{settings.description}</p>
          )}
        </div>

        {loading ? (
          <p style={{ textAlign: 'center', color: 'var(--text-m)' }}>Hirek betoltese...</p>
        ) : news.length === 0 ? (
          <p style={{ textAlign: 'center', color: 'var(--text-m)' }}>Nincs elerheto hir.</p>
        ) : (
          <div className="news-grid" ref={gridRef}>
            {news.map((item, idx) => {
              const color = item.color_variant || 'green';
              return (
                <div
                  key={item.id || idx}
                  className={`news-card news-${color}`}
                  data-animate
                >
                  <div className="news-card-image">
                    {item.image_url ? (
                      <img
                        src={item.image_url}
                        alt={item.title || ''}
                        style={{width:'100%',height:'100%',objectFit:'cover'}}
                      />
                    ) : null}
                    {item.date_published && (
                      <span className={`news-date-badge badge-${color}`}>
                        {item.date_published}
                      </span>
                    )}
                  </div>
                  <div className="news-card-body">
                    {item.category && (
                      <span className={`news-category cat-${color}`}>
                        {item.category}
                      </span>
                    )}
                    <h3>{item.title || ''}</h3>
                    <p>{item.excerpt || ''}</p>
                    {item.slug && (
                      <a href={`/hirek/${item.slug}`} className={`news-link link-${color}`} aria-label={`Bővebben: ${item.title || ''}`}>
                        Bővebben &rarr;
                      </a>
                    )}
                  </div>
                </div>
              );
            })}
          </div>
        )}

        {settings.cta_text && (
          <div className="news-cta">
            <a href={settings.cta_url || '/hirek'} className="btn btn-primary">
              {settings.cta_text}
            </a>
          </div>
        )}
      </div>
    </section>
  );
}

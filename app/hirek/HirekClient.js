'use client';

import { useState, useMemo, useEffect } from 'react';
import Link from 'next/link';
import PageHeroClient from '../../components/sections/PageHeroClient';

const PAGE_SIZE = 9;
const API_BASE = process.env.NEXT_PUBLIC_API_URL || 'http://localhost/mintatobbilay/api';

function resolveImageUrl(url) {
  if (!url) return '';
  if (url.startsWith('http')) return url;
  return (process.env.NEXT_PUBLIC_STATIC_BASE || '') + url;
}

function formatDate(dateStr) {
  if (!dateStr) return '';
  const d = new Date(dateStr);
  return d.toLocaleDateString('hu-HU', { year: 'numeric', month: 'long', day: 'numeric' });
}

export default function HirekClient({ news: initialNews = [] }) {
  const [news, setNews] = useState(initialNews);

  useEffect(() => {
    fetch(`${API_BASE}/news`)
      .then(r => r.ok ? r.json() : null)
      .then(data => { if (Array.isArray(data)) setNews(data); })
      .catch(() => {});
  }, []);
  const [activeCategory, setActiveCategory] = useState('');
  const [page, setPage] = useState(1);

  const categories = useMemo(() => {
    return [...new Set(news.map(n => n.category).filter(Boolean))];
  }, [news]);

  const filtered = useMemo(() => {
    if (!activeCategory) return news;
    return news.filter(n => n.category === activeCategory);
  }, [news, activeCategory]);

  const totalPages = Math.ceil(filtered.length / PAGE_SIZE);
  const paged = filtered.slice((page - 1) * PAGE_SIZE, page * PAGE_SIZE);

  function selectCategory(cat) {
    setActiveCategory(cat);
    setPage(1);
  }

  return (
    <div className="hirek-page">
      <PageHeroClient slug="hirek" fallbackTitle="Hírek" fallbackDesc="Alapítványunk legfrissebb hírei, programbeszámolói és közleményei." variant="page-hero-purple" />

      <div className="hirek-content">
        <div className="container">
          {categories.length > 1 && (
            <div className="hirek-filter">
              <button
                className={`hirek-filter-btn${!activeCategory ? ' active' : ''}`}
                onClick={() => selectCategory('')}
              >
                Összes
              </button>
              {categories.map(cat => (
                <button
                  key={cat}
                  className={`hirek-filter-btn${activeCategory === cat ? ' active' : ''}`}
                  onClick={() => selectCategory(cat)}
                >
                  {cat}
                </button>
              ))}
            </div>
          )}

          {paged.length === 0 ? (
            <p className="hirek-empty">Nincs elérhető hír.</p>
          ) : (
            <div className="hirek-grid">
              {paged.map((item) => {
                const color = item.color_variant || 'green';
                return (
                  <Link key={item.id} href={`/hirek/${item.slug}/`} className={`hirek-card hcard-${color}`}>
                    <div className="hcard-image">
                      {item.image_url ? (
                        <img src={resolveImageUrl(item.image_url)} alt={item.title} />
                      ) : (
                        <div className={`hcard-placeholder hcard-ph-${color}`} />
                      )}
                      <span className={`hcard-category cat-${color}`}>{item.category}</span>
                    </div>
                    <div className="hcard-body">
                      <p className="hcard-date">{formatDate(item.date_published)}</p>
                      <h2 className="hcard-title">{item.title}</h2>
                      {item.excerpt && <p className="hcard-excerpt">{item.excerpt}</p>}
                      <span className={`hcard-link link-${color}`}>Tovább olvasom →</span>
                    </div>
                  </Link>
                );
              })}
            </div>
          )}

          {totalPages > 1 && (
            <div className="hirek-pagination">
              <button
                className="hirek-page-btn"
                onClick={() => setPage(p => Math.max(1, p - 1))}
                disabled={page === 1}
              >
                ← Előző
              </button>
              {Array.from({ length: totalPages }, (_, i) => i + 1).map(p => (
                <button
                  key={p}
                  className={`hirek-page-btn${p === page ? ' active' : ''}`}
                  onClick={() => setPage(p)}
                >
                  {p}
                </button>
              ))}
              <button
                className="hirek-page-btn"
                onClick={() => setPage(p => Math.min(totalPages, p + 1))}
                disabled={page === totalPages}
              >
                Következő →
              </button>
            </div>
          )}
        </div>
      </div>
    </div>
  );
}

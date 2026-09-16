'use client';
import { useState, useEffect, useRef } from 'react';
import { useHeroBg } from '../../lib/useHeroBg';

const API_BASE = process.env.NEXT_PUBLIC_API_URL || '/api';

function formatDate(d) {
  if (!d) return null;
  const date = new Date(d);
  return date.toLocaleDateString('hu-HU', { year: 'numeric', month: 'long', day: 'numeric' });
}

export default function SearchPageClient() {
  const [query, setQuery] = useState('');
  const [results, setResults] = useState(null);
  const [loading, setLoading] = useState(false);
  const heroBg = useHeroBg('hero_bg_kereses');
  const timerRef = useRef(null);

  useEffect(() => {
    const params = new URLSearchParams(window.location.search);
    const q = params.get('q') || '';
    if (q) { setQuery(q); doSearch(q); }
  }, []);

  function doSearch(q) {
    if (q.length < 2) { setResults(null); return; }
    setLoading(true);
    fetch(`${API_BASE}/search?q=${encodeURIComponent(q)}`)
      .then(r => r.json())
      .then(data => { setResults(data); setLoading(false); })
      .catch(() => { setResults({ news: [], programs: [] }); setLoading(false); });
  }

  function handleChange(e) {
    const val = e.target.value;
    setQuery(val);
    clearTimeout(timerRef.current);
    timerRef.current = setTimeout(() => {
      const url = new URL(window.location);
      if (val) url.searchParams.set('q', val); else url.searchParams.delete('q');
      window.history.replaceState({}, '', url);
      doSearch(val);
    }, 350);
  }

  const total = results ? (results.news?.length ?? 0) + (results.programs?.length ?? 0) : 0;
  const hasResults = results && total > 0;
  const noResults = results && total === 0 && query.length >= 2;

  return (
    <div className="search-page">
      <div
        className={`search-hero${heroBg ? ' hero-has-bg' : ''}`}
        style={heroBg ? { background: `linear-gradient(160deg,rgba(0,0,0,0.5) 0%,rgba(0,0,0,0.35) 100%), url(${heroBg}) center/cover no-repeat` } : undefined}
      >
        <div className="container" style={{ position: 'relative', zIndex: 1 }}>
          <h1 className="search-hero-title">Keresés</h1>
          <div className="search-box-wrap">
            <div className="search-box">
              <svg className="search-box-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5" strokeLinecap="round" strokeLinejoin="round">
                <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
              </svg>
              <input
                type="search"
                autoFocus
                value={query}
                onChange={handleChange}
                placeholder="Keresés hírek és programok között…"
                className="search-box-input"
              />
              {loading && <span className="search-box-spinner" />}
            </div>
          </div>
        </div>
      </div>

      <div className="search-results container">
        {noResults && (
          <div className="search-empty">
            <div className="search-empty-icon">🔍</div>
            <h2>Nincs találat</h2>
            <p>„<strong>{query}</strong>" keresésre nem találtunk egyező tartalmat.</p>
          </div>
        )}

        {hasResults && (
          <p className="search-count">{total} találat a(z) „<strong>{query}</strong>" keresésre</p>
        )}

        {results?.news?.length > 0 && (
          <div className="search-section">
            <h2 className="search-section-title">Hírek</h2>
            <div className="search-items">
              {results.news.map(n => (
                <a key={n.id} href={`/hirek/${n.slug}/`} className="search-item">
                  <div className="search-item-type">Hír</div>
                  <h3 className="search-item-title">{n.title}</h3>
                  {n.excerpt && <p className="search-item-desc">{n.excerpt}</p>}
                  {n.date_published && <span className="search-item-date">{formatDate(n.date_published)}</span>}
                </a>
              ))}
            </div>
          </div>
        )}

        {results?.programs?.length > 0 && (
          <div className="search-section">
            <h2 className="search-section-title">Programok</h2>
            <div className="search-items">
              {results.programs.map(p => (
                <a key={p.id} href="/programok/" className="search-item">
                  <div className="search-item-type">Program</div>
                  <h3 className="search-item-title">{p.title}</h3>
                  {p.description && <p className="search-item-desc">{p.description}</p>}
                  {p.date_start && <span className="search-item-date">{formatDate(p.date_start)}</span>}
                </a>
              ))}
            </div>
          </div>
        )}
      </div>
    </div>
  );
}

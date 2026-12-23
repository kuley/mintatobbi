'use client';

import { useState, useEffect } from 'react';
import mammoth from 'mammoth';
import { sanitizeHtml } from '../lib/sanitizeHtml';
import PageHeroClient from '../../components/sections/PageHeroClient';

const API_BASE = process.env.NEXT_PUBLIC_API_URL || 'http://localhost/mintatobbilay/api';

function formatSize(bytes) {
  if (!bytes) return '';
  if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(0) + ' KB';
  return (bytes / 1024 / 1024).toFixed(1) + ' MB';
}

export default function NaploClient({ entries: initialEntries = [] }) {
  const [entries, setEntries] = useState(initialEntries);

  useEffect(() => {
    fetch(`${API_BASE}/diary`)
      .then(r => r.ok ? r.json() : null)
      .then(data => { if (Array.isArray(data)) setEntries(data); })
      .catch(() => {});
  }, []);
  const [readerHtml, setReaderHtml] = useState(null);
  const [readerTitle, setReaderTitle] = useState('');
  const [loading, setLoading] = useState(false);

  const byYear = entries.reduce((acc, r) => {
    if (!acc[r.year]) acc[r.year] = [];
    acc[r.year].push(r);
    return acc;
  }, {});
  const years = Object.keys(byYear).sort((a, b) => b - a);

  async function openReader(entry) {
    setLoading(true);
    setReaderTitle(entry.title);
    setReaderHtml(null);
    try {
      const API_BASE = process.env.NEXT_PUBLIC_API_URL || 'http://localhost/mintatobbilay/api';
      const res = await fetch(`${API_BASE}/diary-file?id=${entry.id}`);
      const arrayBuffer = await res.arrayBuffer();
      const result = await mammoth.convertToHtml({ arrayBuffer });
      setReaderHtml(result.value);
    } catch {
      setReaderHtml('<p style="color:#dc2626;">Hiba történt a dokumentum betöltésekor.</p>');
    }
    setLoading(false);
  }

  function closeReader() {
    setReaderHtml(null);
    setReaderTitle('');
  }

  return (
    <div className="naplo-page">
      <PageHeroClient slug="horvath-zoli-naploja" fallbackTitle="Horváth Zoli naplója" fallbackDesc="Horváth Zoltán személyes naplóbejegyzései: élmények, gondolatok, pillanatok az alapítvány mindennapjaiból." />

      <div className="naplo-content">
        <div className="container">
          {entries.length === 0 ? (
            <p className="naplo-empty">Hamarosan érkeznek a bejegyzések.</p>
          ) : (
            <div className="naplo-list">
              {years.map(year => (
                <div key={year} className="naplo-year-group">
                  <h2 className="naplo-year-label">{year}</h2>
                  <div className="naplo-items">
                    {byYear[year].map(r => (
                      <div key={r.id} className="naplo-item">
                        <div className="ni-icon">📝</div>
                        <div className="ni-info">
                          <div className="ni-title">{r.title}</div>
                          {r.description && <div className="ni-desc">{r.description}</div>}
                          {r.file_size > 0 && <div className="ni-size">{formatSize(r.file_size)} · Word dokumentum</div>}
                        </div>
                        <div className="ni-actions">
                          <button className="ni-read-btn" onClick={() => openReader(r)}>
                            Olvasás
                          </button>
                          <a
                            href={r.file_url}
                            target="_blank"
                            rel="noopener noreferrer"
                            className="ni-download-btn"
                            download
                          >
                            Letöltés ↓
                          </a>
                        </div>
                      </div>
                    ))}
                  </div>
                </div>
              ))}
            </div>
          )}
        </div>
      </div>

      {(readerHtml !== null || loading) && (
        <div className="naplo-reader-overlay" onClick={closeReader}>
          <div className="naplo-reader" onClick={e => e.stopPropagation()}>
            <div className="naplo-reader-header">
              <h2 className="naplo-reader-title">{readerTitle}</h2>
              <button className="naplo-reader-close" onClick={closeReader}>✕</button>
            </div>
            <div className="naplo-reader-body">
              {loading ? (
                <div className="naplo-reader-loading">Betöltés…</div>
              ) : (
                <div className="naplo-reader-content" dangerouslySetInnerHTML={{ __html: sanitizeHtml(readerHtml) }} />
              )}
            </div>
          </div>
        </div>
      )}
    </div>
  );
}

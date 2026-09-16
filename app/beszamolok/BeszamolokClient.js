'use client';

import { useState, useEffect } from 'react';
import PageHeroClient from '../../components/sections/PageHeroClient';

const API_BASE = process.env.NEXT_PUBLIC_API_URL || 'http://localhost/mintatobbilay/api';

function formatSize(bytes) {
  if (!bytes) return '';
  if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(0) + ' KB';
  return (bytes / 1024 / 1024).toFixed(1) + ' MB';
}

export default function BeszamolokClient({ reports: initialReports = [] }) {
  const [reports, setReports] = useState(initialReports);

  useEffect(() => {
    fetch(`${API_BASE}/reports`)
      .then(r => r.ok ? r.json() : null)
      .then(data => { if (Array.isArray(data)) setReports(data); })
      .catch(() => {});
  }, []);
  const byYear = reports.reduce((acc, r) => {
    if (!acc[r.year]) acc[r.year] = [];
    acc[r.year].push(r);
    return acc;
  }, {});
  const years = Object.keys(byYear).sort((a, b) => b - a);

  return (
    <div className="beszamolok-page">
      <PageHeroClient slug="beszamolok" fallbackTitle="Éves beszámolók" fallbackDesc="Alapítványunk működéséről és gazdálkodásáról évente közhasznúsági jelentést készítünk." />

      <div className="beszamolok-content">
        <div className="container">
          {reports.length === 0 ? (
            <p className="beszamolok-empty">Hamarosan elérhetők lesznek a dokumentumok.</p>
          ) : (
            <div className="beszamolok-list">
              {years.map(year => (
                <div key={year} className="beszamolok-year-group">
                  <h2 className="beszamolok-year-label">{year}</h2>
                  <div className="beszamolok-items">
                    {byYear[year].map(r => (
                      <a
                        key={r.id}
                        href={r.file_url}
                        target="_blank"
                        rel="noopener noreferrer"
                        className="beszamolok-item"
                        download
                      >
                        <div className="bi-icon">📄</div>
                        <div className="bi-info">
                          <div className="bi-title">{r.title}</div>
                          {r.description && <div className="bi-desc">{r.description}</div>}
                          {r.file_size > 0 && <div className="bi-size">{formatSize(r.file_size)} · PDF</div>}
                        </div>
                        <div className="bi-download">
                          <span className="bi-download-btn">Letöltés ↓</span>
                        </div>
                      </a>
                    ))}
                  </div>
                </div>
              ))}
            </div>
          )}
        </div>
      </div>
    </div>
  );
}

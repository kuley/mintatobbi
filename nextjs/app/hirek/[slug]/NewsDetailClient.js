'use client';

import { useState, useEffect, useCallback } from 'react';
import { useParams } from 'next/navigation';
import Link from 'next/link';
import { sanitizeHtml } from '../../lib/sanitizeHtml';

const API_BASE = process.env.NEXT_PUBLIC_API_URL || '/api';

function resolveImageUrl(url) {
  if (!url) return '';
  if (url.startsWith('http')) return url;
  return (process.env.NEXT_PUBLIC_STATIC_BASE || '') + url;
}

function altFromUrl(url, fallback = '') {
  if (!url) return fallback;
  const filename = url.split('/').pop() || '';
  const name = filename.replace(/\.[^.]+$/, '');
  return name.replace(/[-_]+/g, ' ').replace(/^\w/, c => c.toUpperCase());
}

export default function NewsDetailClient() {
  const params = useParams();
  const routerSlug = params?.slug;
  // When Apache serves _placeholder/index.html for an unknown slug, the router
  // sees "_placeholder" but the real slug is in the browser URL path segment.
  const slug = (routerSlug === '_placeholder' || !routerSlug)
    ? (typeof window !== 'undefined'
        ? window.location.pathname.replace(/\/$/, '').split('/').pop()
        : routerSlug)
    : routerSlug;
  const [news, setNews] = useState(null);
  const [notFound, setNotFound] = useState(false);
  const [lightbox, setLightbox] = useState(null);

  useEffect(() => {
    if (!slug || slug === '_placeholder') return;
    fetch(`${API_BASE}/news/${slug}`)
      .then(r => {
        if (!r.ok) { setNotFound(true); return null; }
        return r.json();
      })
      .then(data => { if (data) setNews(data); })
      .catch(() => setNotFound(true));
  }, [slug]);

  const images = news?.images || [];

  const openLightbox = useCallback((i) => setLightbox(i), []);
  const closeLightbox = useCallback(() => setLightbox(null), []);
  const prevImage = useCallback(() => setLightbox(i => (i - 1 + images.length) % images.length), [images.length]);
  const nextImage = useCallback(() => setLightbox(i => (i + 1) % images.length), [images.length]);

  useEffect(() => {
    if (lightbox === null) return;
    const handler = (e) => {
      if (e.key === 'Escape') closeLightbox();
      if (e.key === 'ArrowLeft') prevImage();
      if (e.key === 'ArrowRight') nextImage();
    };
    window.addEventListener('keydown', handler);
    return () => window.removeEventListener('keydown', handler);
  }, [lightbox, closeLightbox, prevImage, nextImage]);

  if (notFound) return (
    <div className="news-detail-notfound">
      <p>A hír nem található.</p>
      <Link href="/" className="btn btn-primary">Vissza a főoldalra</Link>
    </div>
  );

  if (!news) return (
    <div className="news-detail-loading">
      <div className="news-detail-spinner" />
    </div>
  );

  const color = news.color_variant || 'green';

  return (
    <article className={`news-detail news-detail-${color}`}>
      <div className={`news-detail-hero ndhero-${color}`}>
        <div className="container">
          <Link href="/#hirek" className="news-detail-back">← Vissza</Link>
          <div className="news-detail-meta">
            {news.category && <span className={`news-category cat-${color}`}>{news.category}</span>}
            {news.date_published && <span className="news-detail-date">{news.date_published}</span>}
          </div>
          <h1 className="news-detail-title">{news.title}</h1>
          {news.excerpt && <p className="news-detail-excerpt">{news.excerpt}</p>}
        </div>
      </div>

      {news.image_url && (
        <div className="news-detail-image-wrap">
          <div className="container">
            <img
              src={resolveImageUrl(news.image_url)}
              alt={news.title}
              className="news-detail-image"
            />
          </div>
        </div>
      )}

      <div className="container">
        <div className="news-detail-body">
          {news.body ? (
            <div dangerouslySetInnerHTML={{ __html: sanitizeHtml(news.body) }} />
          ) : (
            <p>{news.excerpt}</p>
          )}
        </div>
        {images.length > 0 && (
          <div className="news-detail-gallery">
            <h2 className="news-detail-gallery-title">Képek</h2>
            <div className="ndg-grid">
              {images.map((img, i) => (
                <button key={img.id} className="ndg-thumb" onClick={() => openLightbox(i)}>
                  <img src={resolveImageUrl(img.url)} alt={img.caption || altFromUrl(img.url, `Kép ${i + 1}`)} />
                  {img.caption && <span className="ndg-caption">{img.caption}</span>}
                </button>
              ))}
            </div>
          </div>
        )}

        <div className="news-detail-footer">
          <Link href="/" className="btn btn-outline">← Vissza a főoldalra</Link>
        </div>
      </div>

      {lightbox !== null && (
        <div className="ndg-lightbox" onClick={closeLightbox}>
          <button className="ndg-lb-close" onClick={e => { e.stopPropagation(); closeLightbox(); }}>×</button>
          <button className="ndg-lb-arrow ndg-lb-prev" onClick={e => { e.stopPropagation(); prevImage(); }}>❮</button>
          <div className="ndg-lb-content" onClick={e => e.stopPropagation()}>
            <img src={resolveImageUrl(images[lightbox].url)} alt={images[lightbox].caption || altFromUrl(images[lightbox].url)} />
            {images[lightbox].caption && <p className="ndg-lb-caption">{images[lightbox].caption}</p>}
            <p className="ndg-lb-counter">{lightbox + 1} / {images.length}</p>
          </div>
          <button className="ndg-lb-arrow ndg-lb-next" onClick={e => { e.stopPropagation(); nextImage(); }}>❯</button>
        </div>
      )}
    </article>
  );
}

'use client';

import { useState, useEffect, useRef, useCallback } from 'react';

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

function useLightbox(images) {
  const [index, setIndex] = useState(null);
  const close = useCallback(() => setIndex(null), []);
  const prev = useCallback(() => setIndex(i => Math.max(0, i - 1)), []);
  const next = useCallback(() => setIndex(i => Math.min(images.length - 1, i + 1)), [images.length]);

  useEffect(() => {
    if (index === null) return;
    const onKey = (e) => {
      if (e.key === 'Escape') close();
      if (e.key === 'ArrowLeft') prev();
      if (e.key === 'ArrowRight') next();
      if (e.key === 'Tab') {
        e.preventDefault();
        const focusable = document.querySelectorAll('.lightbox button');
        if (!focusable.length) return;
        const cur = Array.from(focusable).indexOf(document.activeElement);
        const nxt = e.shiftKey ? (cur - 1 + focusable.length) % focusable.length : (cur + 1) % focusable.length;
        focusable[nxt].focus();
      }
    };
    window.addEventListener('keydown', onKey);
    return () => window.removeEventListener('keydown', onKey);
  }, [index, close, prev, next]);

  return { index, open: setIndex, close, prev, next };
}

function Lightbox({ images, index, close, prev, next }) {
  if (index === null) return null;
  const img = images[index];
  return (
    <div className="lightbox" onClick={close} role="dialog" aria-modal="true">
      <button className="lightbox-close" onClick={e => { e.stopPropagation(); e.preventDefault(); close(); }} aria-label="Bezárás">×</button>
      {index > 0 && (
        <button className="lightbox-prev" onClick={e => { e.stopPropagation(); prev(); }} aria-label="Előző">❮</button>
      )}
      <div className="lightbox-content" onClick={e => e.stopPropagation()}>
        <img src={resolveImageUrl(img?.url)} alt={img?.caption || altFromUrl(img?.url)} />
        {img?.caption && <p className="lightbox-caption">{img.caption}</p>}
        <p className="lightbox-counter">{index + 1} / {images.length}</p>
      </div>
      {index < images.length - 1 && (
        <button className="lightbox-next" onClick={e => { e.stopPropagation(); next(); }} aria-label="Következő">❯</button>
      )}
    </div>
  );
}

function AlbumGrid({ albums, onOpen }) {
  const gridRef = useRef(null);
  useEffect(() => {
    const grid = gridRef.current;
    if (!grid || albums.length === 0) return;
    const observer = new IntersectionObserver(
      entries => entries.forEach(e => { if (e.isIntersecting) { e.target.classList.add('visible'); observer.unobserve(e.target); } }),
      { threshold: 0.08 }
    );
    observer.observe(grid);
    return () => observer.disconnect();
  }, [albums]);

  if (albums.length === 0) return null;

  return (
    <div className="gallery-albums-grid" ref={gridRef} data-animate>
      {albums.map(album => (
        <button
          key={album.id}
          className="gallery-album-card"
          onClick={() => onOpen(album)}
          aria-label={album.name}
        >
          <div className="gallery-album-cover">
            {album.cover_image_url
              ? <img src={resolveImageUrl(album.cover_image_url)} alt={album.name} loading="lazy" />
              : <span className="gallery-album-placeholder">📷</span>
            }
            <span className="gallery-album-count">{album.image_count} kép</span>
          </div>
          <span className="gallery-album-name">{album.name}</span>
          {album.description && <span className="gallery-album-desc">{album.description}</span>}
        </button>
      ))}
    </div>
  );
}

function ImageGrid({ images, onOpen }) {
  const gridRef = useRef(null);
  useEffect(() => {
    const grid = gridRef.current;
    if (!grid || images.length === 0) return;
    const observer = new IntersectionObserver(
      entries => entries.forEach(e => { if (e.isIntersecting) { e.target.classList.add('visible'); observer.unobserve(e.target); } }),
      { threshold: 0.08 }
    );
    observer.observe(grid);
    return () => observer.disconnect();
  }, [images]);

  return (
    <div className="gallery-grid" ref={gridRef} data-animate>
      {images.map((img, i) => (
        <button
          key={img.id}
          className="gallery-item"
          onClick={() => onOpen(i)}
          aria-label={img.caption || `Kép ${i + 1}`}
        >
          <img
            src={resolveImageUrl(img.url)}
            alt={img.caption || altFromUrl(img.url, `Kép ${i + 1}`)}
            loading="lazy"
          />
          {img.caption && <span className="gallery-caption">{img.caption}</span>}
        </button>
      ))}
    </div>
  );
}

export default function GallerySection({ section }) {
  const { settings = {} } = section;
  const [albums, setAlbums] = useState(null);
  const [openAlbum, setOpenAlbum] = useState(null);
  const [albumImages, setAlbumImages] = useState([]);
  const [loadingAlbum, setLoadingAlbum] = useState(false);
  const lb = useLightbox(albumImages);

  useEffect(() => {
    fetch(`${API_BASE}/gallery/albums`)
      .then(r => r.json())
      .then(data => setAlbums(Array.isArray(data) ? data : []))
      .catch(() => setAlbums([]));
  }, []);

  const handleOpenAlbum = useCallback(async (album) => {
    setOpenAlbum(album);
    setLoadingAlbum(true);
    try {
      const data = await fetch(`${API_BASE}/gallery/albums/${album.slug}`).then(r => r.json());
      setAlbumImages(Array.isArray(data.images) ? data.images : []);
    } catch {
      setAlbumImages([]);
    } finally {
      setLoadingAlbum(false);
    }
  }, []);

  const handleBack = useCallback(() => {
    setOpenAlbum(null);
    setAlbumImages([]);
    lb.close();
  }, [lb]);

  if (albums === null) return null;
  if (albums.length === 0) return null;

  return (
    <section className="section gallery-section">
      <div className="container">
        {(settings.title || settings.description) && !openAlbum && (
          <div className="section-header">
            {settings.title && <h2 className="section-title">{settings.title}</h2>}
            {settings.description && <p className="section-desc">{settings.description}</p>}
          </div>
        )}

        {!openAlbum ? (
          <AlbumGrid albums={albums} onOpen={handleOpenAlbum} />
        ) : (
          <div className="gallery-album-view">
            <div className="gallery-album-nav">
              <button className="gallery-back-btn" onClick={handleBack} aria-label="Vissza az albumokhoz">
                ← Albumok
              </button>
              <h2 className="gallery-album-view-title">{openAlbum.name}</h2>
            </div>
            {openAlbum.description && (
              <p className="gallery-album-view-desc">{openAlbum.description}</p>
            )}
            {loadingAlbum ? (
              <div className="gallery-loading">Betöltés...</div>
            ) : albumImages.length === 0 ? (
              <div className="gallery-empty">Még nincsenek képek ebben az albumban.</div>
            ) : (
              <ImageGrid images={albumImages} onOpen={lb.open} />
            )}
          </div>
        )}
      </div>

      <Lightbox images={albumImages} index={lb.index} close={lb.close} prev={lb.prev} next={lb.next} />
    </section>
  );
}

'use client';

import { useEffect, useRef } from 'react';

export default function TextBlockSection({ section }) {
  const { settings = {} } = section;
  const ref = useRef(null);

  useEffect(() => {
    const el = ref.current;
    if (!el) return;
    const observer = new IntersectionObserver(
      entries => entries.forEach(e => { if (e.isIntersecting) { e.target.classList.add('visible'); observer.unobserve(e.target); } }),
      { threshold: 0.08 }
    );
    observer.observe(el);
    return () => observer.disconnect();
  }, []);

  const paragraphs = (settings.body || '').split('\n').filter(p => p.trim());

  return (
    <section className="section text-block-section">
      <div className="container">
        <div className="text-block-wrap" ref={ref} data-animate>
          {settings.title && (
            <h2 className="section-title text-block-title">{settings.title}</h2>
          )}
          <div className="text-block-body">
            {paragraphs.map((p, i) => (
              <p key={i}>{p}</p>
            ))}
          </div>
        </div>
      </div>
    </section>
  );
}

'use client';

import { useEffect, useRef } from 'react';

export default function QuoteSection({ section }) {
  const { settings = {} } = section;
  const blockRef = useRef(null);

  useEffect(() => {
    const block = blockRef.current;
    if (!block) return;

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

    observer.observe(block);
    return () => observer.disconnect();
  }, []);

  return (
    <section className="section quote-section">
      <div className="container">
        <div className="quote-block" ref={blockRef} data-animate>
          <div className="quote-rainbow-line" />

          <svg className="quote-mark" viewBox="0 0 60 48" fill="currentColor" xmlns="http://www.w3.org/2000/svg">
            <path d="M0 48V28.8C0 12.8 9.6 3.2 28.8 0L32 6.4C22.4 9.6 17.6 16 16 25.6H28.8V48H0ZM31.2 48V28.8C31.2 12.8 40.8 3.2 60 0L63.2 6.4C53.6 9.6 48.8 16 47.2 25.6H60V48H31.2Z" />
          </svg>

          <blockquote>{settings.quote || ''}</blockquote>
          {settings.author && (
            <cite>{settings.author}</cite>
          )}

          <div className="quote-rainbow-line" style={{ marginTop: '32px' }} />
        </div>
      </div>
    </section>
  );
}

'use client';

import { useEffect, useState } from 'react';
import PageHeroSection from './PageHeroSection';

const API_BASE = process.env.NEXT_PUBLIC_API_URL || 'http://localhost/mintatobbilay/api';

export default function PageHeroClient({ slug, fallbackTitle, fallbackDesc, variant }) {
  const [section, setSection] = useState(null);

  useEffect(() => {
    fetch(`${API_BASE}/pages/${slug}`)
      .then(r => r.ok ? r.json() : null)
      .then(page => {
        if (!page) return;
        const hero = (page.sections || []).find(s => s.section_type === 'page-hero');
        if (hero) setSection(hero);
      })
      .catch(() => {});
  }, [slug]);

  const s = section || {
    settings: { title: fallbackTitle || '', description: fallbackDesc || '' },
    section_variant: variant || 'page-hero-purple',
  };

  return <PageHeroSection section={s} />;
}

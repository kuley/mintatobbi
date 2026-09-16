'use client';

import { useEffect, useState } from 'react';
import SectionMapper from '../../lib/sectionMapper';

const API_BASE = process.env.NEXT_PUBLIC_API_URL || 'http://localhost/mintatobbilay/api';

export default function DynamicPageClient() {
  const [sections, setSections] = useState([]);

  useEffect(() => {
    const path = window.location.pathname;
    const slug = path.replace(/^\/|\/$/g, '');
    if (!slug) return;
    fetch(`${API_BASE}/pages/${slug}`)
      .then(r => r.ok ? r.json() : null)
      .then(page => { if (page?.sections) setSections(page.sections); })
      .catch(() => {});
  }, []);

  return <SectionMapper sections={sections} />;
}

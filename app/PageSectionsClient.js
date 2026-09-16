'use client';

import { useEffect, useState } from 'react';
import SectionMapper from '../lib/sectionMapper';

const API_BASE = process.env.NEXT_PUBLIC_API_URL || 'http://localhost/mintatobbilay/api';

export default function PageSectionsClient({ pageSlug }) {
  const [sections, setSections] = useState(null);

  useEffect(() => {
    fetch(`${API_BASE}/pages/${pageSlug}`)
      .then(r => r.ok ? r.json() : null)
      .then(page => { setSections(page?.sections || []); })
      .catch(() => { setSections([]); });
  }, [pageSlug]);

  if (sections === null) {
    return (
      <div style={{ paddingTop: '80px', overflow: 'hidden' }}>
        <div className="hero-skeleton" />
      </div>
    );
  }

  return (
    <div style={{ paddingTop: '80px', overflow: 'hidden' }}>
      <SectionMapper sections={sections} />
    </div>
  );
}

import DynamicPageClient from './DynamicPageClient';

const API_BASE = process.env.NEXT_PUBLIC_API_URL || 'http://localhost/mintatobbilay/api';
const SITE_URL = process.env.NEXT_PUBLIC_SITE_URL || 'https://www.mintatobbiember.hu';
const SITE_NAME = 'Mint a többi ember Alapítvány';

export const dynamicParams = false;

export async function generateStaticParams() {
  try {
    const res = await fetch(`${API_BASE}/pages`);
    if (!res.ok) return [{ slug: '_placeholder' }];
    const pages = await res.json();
    const list = Array.isArray(pages) ? pages.map(p => ({ slug: p.slug })) : [];
    return list.length > 0 ? list : [{ slug: '_placeholder' }];
  } catch {
    return [{ slug: '_placeholder' }];
  }
}

export async function generateMetadata({ params }) {
  const { slug } = await params;
  try {
    const res = await fetch(`${API_BASE}/pages/${slug}`);
    if (!res.ok) return {};
    const page = await res.json();
    return {
      title: page.title,
      description: page.meta_description || page.title,
      alternates: { canonical: `${SITE_URL}/${slug}/` },
      openGraph: {
        title: `${page.title} | ${SITE_NAME}`,
        description: page.meta_description || page.title,
        url: `${SITE_URL}/${slug}/`,
        siteName: SITE_NAME,
        locale: 'hu_HU',
      },
    };
  } catch {
    return {};
  }
}

export default function DynamicPage({ params }) {
  return <DynamicPageClient />;
}

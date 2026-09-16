import ProgramDetailClient from './ProgramDetailClient';

const API_BASE = process.env.NEXT_PUBLIC_API_URL || 'http://localhost/mintatobbilay/api';
const SITE_URL = process.env.NEXT_PUBLIC_SITE_URL || 'https://www.mintatobbiember.hu';
const STATIC_BASE = process.env.NEXT_PUBLIC_STATIC_BASE || '';
const SITE_NAME = 'Mint a többi ember Alapítvány';

export const dynamicParams = false;

export async function generateStaticParams() {
  try {
    const res = await fetch(`${API_BASE}/programs`);
    if (!res.ok) return [{ slug: '_placeholder' }];
    const programs = await res.json();
    const list = Array.isArray(programs) ? programs.map(p => ({ slug: p.slug })) : [];
    // _placeholder always included so the htaccess fallback has a shell page to serve
    return [{ slug: '_placeholder' }, ...list];
  } catch {
    return [{ slug: '_placeholder' }];
  }
}

export async function generateMetadata({ params }) {
  const { slug } = await params;
  try {
    const res = await fetch(`${API_BASE}/programs/${slug}`);
    if (!res.ok) return {};
    const prog = await res.json();
    const imageUrl = prog.image_url
      ? (prog.image_url.startsWith('http') ? prog.image_url : STATIC_BASE + prog.image_url)
      : null;
    return {
      title: prog.title,
      description: prog.description || prog.title,
      alternates: { canonical: `${SITE_URL}/programok/${slug}/` },
      openGraph: {
        type: 'article',
        title: prog.title,
        description: prog.description || prog.title,
        url: `${SITE_URL}/programok/${slug}/`,
        siteName: SITE_NAME,
        locale: 'hu_HU',
        ...(imageUrl && { images: [{ url: imageUrl, alt: prog.title }] }),
      },
      twitter: {
        card: 'summary_large_image',
        title: prog.title,
        description: prog.description || prog.title,
        ...(imageUrl && { images: [imageUrl] }),
      },
    };
  } catch {
    return {};
  }
}

export default function ProgramDetailPage() {
  return <ProgramDetailClient />;
}

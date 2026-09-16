import NewsDetailClient from './NewsDetailClient';

const API_BASE = process.env.NEXT_PUBLIC_API_URL || 'http://localhost/mintatobbilay/api';
const SITE_URL = process.env.NEXT_PUBLIC_SITE_URL || 'https://www.mintatobbiember.hu';
const STATIC_BASE = process.env.NEXT_PUBLIC_STATIC_BASE || '';
const SITE_NAME = 'Mint a többi ember Alapítvány';

export const dynamicParams = false;

export async function generateStaticParams() {
  try {
    const res = await fetch(`${API_BASE}/news`);
    if (!res.ok) return [{ slug: '_placeholder' }];
    const news = await res.json();
    const list = Array.isArray(news) ? news.map(n => ({ slug: n.slug })) : [];
    // _placeholder always included so the htaccess fallback has a shell page to serve
    return [{ slug: '_placeholder' }, ...list];
  } catch {
    return [{ slug: '_placeholder' }];
  }
}

export async function generateMetadata({ params }) {
  const { slug } = await params;
  try {
    const res = await fetch(`${API_BASE}/news/${slug}`);
    if (!res.ok) return {};
    const news = await res.json();
    const imageUrl = news.image_url
      ? (news.image_url.startsWith('http') ? news.image_url : STATIC_BASE + news.image_url)
      : null;
    return {
      title: news.title,
      description: news.excerpt || news.title,
      alternates: { canonical: `${SITE_URL}/hirek/${slug}/` },
      openGraph: {
        type: 'article',
        title: news.title,
        description: news.excerpt || news.title,
        url: `${SITE_URL}/hirek/${slug}/`,
        siteName: SITE_NAME,
        locale: 'hu_HU',
        publishedTime: news.date_published,
        ...(imageUrl && { images: [{ url: imageUrl, alt: news.title }] }),
      },
      twitter: {
        card: 'summary_large_image',
        title: news.title,
        description: news.excerpt || news.title,
        ...(imageUrl && { images: [imageUrl] }),
      },
    };
  } catch {
    return {};
  }
}

export default function NewsDetailPage() {
  return <NewsDetailClient />;
}

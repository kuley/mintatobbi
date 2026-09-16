function parseRainbow(text) {
  if (!text) return text;
  const parts = text.split(/\{\{rainbow:(.*?)\}\}/);
  return parts.map((part, i) =>
    i % 2 === 1 ? <span key={i} className="text-rainbow">{part}</span> : part
  );
}

function resolveImageUrl(url) {
  if (!url) return null;
  if (url.startsWith('http')) return url;
  return (process.env.NEXT_PUBLIC_STATIC_BASE || '') + url;
}

export default function PageHeroSection({ section }) {
  const { settings = {}, section_variant } = section;

  const variantClass = section_variant || 'page-hero-purple';

  const bgImage = resolveImageUrl(settings.bg_image);

  return (
    <section
      className={`page-hero ${variantClass}${bgImage ? ' page-hero-has-bg' : ''}`}
      style={bgImage ? { backgroundImage: `url(${bgImage})` } : undefined}
    >
      {!bgImage && (
        <div className="hero-bg">
          <div className="hero-blob hero-blob-1" />
          <div className="hero-blob hero-blob-2" />
          <div className="hero-blob hero-blob-3" />
        </div>
      )}
      {bgImage && <div className="page-hero-overlay" />}

      <div className="container" style={{ position: 'relative', zIndex: 1 }}>
        {settings.title && (
          <h1 className="page-hero-title">{parseRainbow(settings.title)}</h1>
        )}
        {settings.description && (
          <p className="page-hero-desc">{settings.description}</p>
        )}
      </div>
    </section>
  );
}

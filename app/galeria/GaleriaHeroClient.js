'use client';

import { useHeroBg } from '../../lib/useHeroBg';

export default function GaleriaHeroClient() {
  const heroBg = useHeroBg('hero_bg_galeria');
  return (
    <div
      className={`galeria-hero${heroBg ? ' hero-has-bg' : ''}`}
      style={heroBg ? { background: `linear-gradient(160deg,rgba(0,0,0,0.5) 0%,rgba(0,0,0,0.35) 100%), url(${heroBg}) center/cover no-repeat` } : undefined}
    >
      <div className="container" style={{ position: 'relative', zIndex: 1 }}>
        <h1 className="galeria-hero-title">Galéria</h1>
        <p className="galeria-hero-desc">Képek az alapítvány életéből — programok, táborok, közösségi események.</p>
      </div>
    </div>
  );
}

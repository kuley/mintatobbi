'use client';

import { useHeroBg } from '../../lib/useHeroBg';

export default function KapcsolatHeroClient() {
  const heroBg = useHeroBg('hero_bg_kapcsolat');
  return (
    <div
      className={`kapcsolat-hero${heroBg ? ' hero-has-bg' : ''}`}
      style={heroBg ? { background: `linear-gradient(160deg,rgba(0,0,0,0.5) 0%,rgba(0,0,0,0.35) 100%), url(${heroBg}) center/cover no-repeat` } : undefined}
    >
      <div className="container" style={{ position: 'relative', zIndex: 1 }}>
        <h1 className="kapcsolat-hero-title">Kapcsolat</h1>
        <p className="kapcsolat-hero-desc">
          Vegye fel velünk a kapcsolatot — szívesen válaszolunk minden megkeresésre.
        </p>
      </div>
    </div>
  );
}

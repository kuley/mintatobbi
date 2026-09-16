'use client';

import { useHeroBg } from '../../lib/useHeroBg';

export default function ProgramokHeroClient() {
  const heroBg = useHeroBg('hero_bg_programok');
  return (
    <div
      style={{
        background: heroBg
          ? `linear-gradient(160deg,rgba(0,0,0,0.5) 0%,rgba(0,0,0,0.35) 100%), url(${heroBg}) center/cover no-repeat`
          : 'linear-gradient(135deg,#1a3a5c 0%,#2563eb 100%)',
        color: '#fff', padding: '100px 0 90px', textAlign: 'center',
        position: 'relative',
      }}
    >
      <div className="container" style={{ position: 'relative', zIndex: 1 }}>
        <h1 style={{ fontSize: '2.4rem', fontWeight: 900, margin: '12px 0 16px' }}>Programjaink</h1>
        <p style={{ fontSize: '1rem', opacity: .85, maxWidth: '580px', margin: '0 auto', lineHeight: 1.7 }}>
          Csatlakozz rendezvényeinkhez, táborainkhoz és közösségi programjainkhoz!
        </p>
      </div>
    </div>
  );
}

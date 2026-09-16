import Link from 'next/link';

export const metadata = {
  title: 'Az oldal nem található',
  description: 'A keresett oldal nem létezik vagy eltávolításra került.',
};

export default function NotFound() {
  return (
    <div className="notfound-page">
      <div className="notfound-inner">
        <div className="notfound-code">404</div>
        <h1 className="notfound-title">Az oldal nem található</h1>
        <p className="notfound-desc">
          A keresett oldal nem létezik, esetleg megváltozott a címe, vagy eltávolításra került.
        </p>
        <div className="notfound-actions">
          <Link href="/" className="btn btn-primary">Vissza a főoldalra</Link>
          <Link href="/kapcsolat/" className="btn btn-outline">Kapcsolat</Link>
        </div>
        <div className="notfound-links">
          <p>Talán ezeket kerested:</p>
          <ul>
            <li><Link href="/hirek/">Hírek</Link></li>
            <li><Link href="/programok/">Programok</Link></li>
            <li><Link href="/galeria/">Galéria</Link></li>
            <li><Link href="/rolunk/">Rólunk</Link></li>
          </ul>
        </div>
      </div>
    </div>
  );
}

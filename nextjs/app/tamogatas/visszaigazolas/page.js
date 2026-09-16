import { Suspense } from 'react';
import VisszaigazolasClient from './VisszaigazolasClient';

export const metadata = {
  title: 'Fizetés visszaigazolása',
  robots: { index: false },
};

export default function VisszaigazolasPage() {
  return (
    <Suspense fallback={
      <div className="visszaigazolas-wrap">
        <div className="container">
          <div className="visszaigazolas-card">
            <div className="vissza-spinner" />
            <p>Betöltés...</p>
          </div>
        </div>
      </div>
    }>
      <VisszaigazolasClient />
    </Suspense>
  );
}

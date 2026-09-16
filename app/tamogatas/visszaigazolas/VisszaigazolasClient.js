'use client';

import { useEffect, useState } from 'react';
import { useSearchParams } from 'next/navigation';
import Link from 'next/link';

const API_BASE = process.env.NEXT_PUBLIC_API_URL || '/api';

export default function VisszaigazolasClient() {
  const searchParams = useSearchParams();
  const [result, setResult] = useState(null);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    const r = searchParams.get('r');
    const s = searchParams.get('s');
    if (!r || !s) {
      setResult({ status: 'unknown' });
      setLoading(false);
      return;
    }

    fetch(`${API_BASE}/donate/confirm?r=${encodeURIComponent(r)}&s=${encodeURIComponent(s)}`)
      .then(res => res.json())
      .then(data => setResult(data))
      .catch(() => setResult({ status: 'unknown' }))
      .finally(() => setLoading(false));
  }, [searchParams]);

  if (loading) {
    return (
      <div className="visszaigazolas-wrap">
        <div className="container">
          <div className="visszaigazolas-card">
            <div className="vissza-spinner" />
            <p>Ellenőrzés...</p>
          </div>
        </div>
      </div>
    );
  }

  const isSuccess  = result?.status === 'success';
  const isCancelled = result?.status === 'cancelled';
  const isFailed   = result?.status === 'failed' || result?.status === 'timeout';

  return (
    <div className="visszaigazolas-wrap">
      <div className="container">
        <div className={`visszaigazolas-card ${isSuccess ? 'vk-success' : isCancelled ? 'vk-cancel' : 'vk-error'}`}>
          <div className="vk-icon">
            {isSuccess ? '🎉' : isCancelled ? '↩️' : '❌'}
          </div>

          {isSuccess && (
            <>
              <h1 className="vk-title">Köszönjük az adományod!</h1>
              <p className="vk-desc">Sikeresen feldolgoztuk a fizetésedet. Adományod a fogyatékossággal élő fiatalok mindennapjait segíti.</p>
              {result?.amount && (
                <div className="vk-amount">
                  {parseInt(result.amount, 10).toLocaleString('hu-HU')} Ft
                </div>
              )}
            </>
          )}

          {isCancelled && (
            <>
              <h1 className="vk-title">Fizetés megszakítva</h1>
              <p className="vk-desc">A fizetést megszakítottad. Ha szeretnél adományozni, bármikor visszatérhetsz.</p>
            </>
          )}

          {isFailed && (
            <>
              <h1 className="vk-title">Fizetés sikertelen</h1>
              <p className="vk-desc">A fizetés nem sikerült. Kérjük próbáld újra, vagy válassz másik fizetési módot.</p>
            </>
          )}

          {!isSuccess && !isCancelled && !isFailed && (
            <>
              <h1 className="vk-title">Ismeretlen állapot</h1>
              <p className="vk-desc">Nem tudtuk meghatározni a fizetés állapotát. Kérjük vedd fel velünk a kapcsolatot.</p>
            </>
          )}

          <div className="vk-actions">
            {!isSuccess && (
              <Link href="/tamogatas/" className="btn btn-orange">
                Próbáld újra
              </Link>
            )}
            <Link href="/" className="btn btn-outline">
              Vissza a főoldalra
            </Link>
          </div>
        </div>
      </div>
    </div>
  );
}

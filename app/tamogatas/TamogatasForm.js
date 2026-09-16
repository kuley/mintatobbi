const ADJUKOSSZE_FORM_URL = 'https://adjukossze.hu/adomanygyujtes/egyutt-egy-onallobb-eletert-4405/tamogatom/keret';

export default function TamogatasForm() {
  return (
    <div className="tamogatas-content">
      <div className="container">

        <div className="tamogatas-grid">

          {/* Bal oszlop — miért támogass */}
          <div className="tamogatas-why">
            <div className="tamogatas-why-card tw-blue">
              <div className="tw-icon">🎯</div>
              <h3>Mire megy a pénz?</h3>
              <p>Adományod közvetlenül a nappali foglalkoztatóban élő fiatalok programjaira, eszközeire és fejlesztéseire fordítódik.</p>
            </div>
            <div className="tamogatas-why-card tw-orange">
              <div className="tw-icon">💛</div>
              <h3>Rendszeres támogatás</h3>
              <p>Havi rendszeres adományoddal stabil hátteret biztosítasz — a folyamatos tervezés lehetővé teszi a hosszú távú fejlesztéseket.</p>
            </div>
            <div className="tamogatas-why-card tw-green">
              <div className="tw-icon">🏦</div>
              <h3>Átutalással is támogathatsz</h3>
              <p>Bankszámlaszám: <strong>65900107-13031778</strong></p>
              <p style={{ marginTop: 6, fontSize: '0.85rem', color: 'var(--text-l)' }}>Közlemény: Adomány</p>
            </div>
            <div className="tamogatas-why-card tw-purple">
              <div className="tw-icon">📋</div>
              <h3>Adója 1%-a</h3>
              <p>Szja-bevallásban is megjelölhetsz minket kedvezményezettként. Adószám: <strong>18711516-1-13</strong></p>
            </div>
          </div>

          {/* Jobb oszlop — Adjukössze form */}
          <div className="tamogatas-form-wrap">
            <div className="tamogatas-form-card tamogatas-form-card--embed">
              <h2 className="tamogatas-form-title">Online adomány</h2>

              <iframe
                src={ADJUKOSSZE_FORM_URL}
                title="Adjukössze - Adományozás indítása"
                width="100%"
                height="680"
                style={{ border: 0, display: 'block', borderRadius: 'var(--r)' }}
                allowpaymentrequest="true"
              />

              <p className="tamogatas-secure-note">
                🔒 Biztonságos fizetés — Adjukössze / SimplePay (OTP Bank)
              </p>
            </div>
          </div>

        </div>
      </div>
    </div>
  );
}

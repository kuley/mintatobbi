const ADJUKOSSZE_BASE = 'https://adjukossze.hu/adomanygyujtes/egyutt-egy-onallobb-eletert-4405';
const ADJUKOSSZE_WIDGET_EGYSZERI = ADJUKOSSZE_BASE + '/keret/egyszeri';
const ADJUKOSSZE_WIDGET_RENDSZERES = ADJUKOSSZE_BASE + '/keret/rendszeres';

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
              <p>Havi rendszeres adományoddal stabil hátteret biztosítasz. A folyamatos tervezés lehetővé teszi a hosszú távú fejlesztéseket.</p>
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

          {/* Jobb oszlop: Adjukössze widgetek */}
          <div className="tamogatas-form-wrap">
            <div className="tamogatas-form-card tamogatas-form-card--embed">
              <h2 className="tamogatas-form-title">Online adomány</h2>

              <p className="tamogatas-form-desc">
                Az online adományozás a fizetési folyamat miatt egy új lapon, az Adjukössze oldalán történik.
              </p>

              <div className="tamogatas-widgets">
                <iframe
                  src={ADJUKOSSZE_WIDGET_EGYSZERI}
                  title="Egyszeri adományozás"
                  width="235"
                  height="85"
                  style={{ border: 0 }}
                />
                <iframe
                  src={ADJUKOSSZE_WIDGET_RENDSZERES}
                  title="Rendszeres adományozás"
                  width="235"
                  height="85"
                  style={{ border: 0 }}
                />
              </div>

              <p className="tamogatas-secure-note">
                🔒 Biztonságos fizetés: Adjukössze / SimplePay (OTP Bank)
              </p>
            </div>
          </div>

        </div>
      </div>
    </div>
  );
}

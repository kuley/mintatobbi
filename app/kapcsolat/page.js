import CopyButton from './CopyButton';
import PageHeroClient from '../../components/sections/PageHeroClient';

export const metadata = {
  title: 'Kapcsolat',
  description: 'Vegye fel velünk a kapcsolatot — szívesen válaszolunk minden megkeresésre. Alapítványunk elérhetőségei, székhely és pénzügyi adatok.',
  alternates: { canonical: 'https://www.mintatobbiember.hu/kapcsolat/' },
  openGraph: {
    title: 'Kapcsolat | Mint a többi ember Alapítvány',
    description: 'Vegye fel velünk a kapcsolatot — szívesen válaszolunk minden megkeresésre.',
    url: 'https://www.mintatobbiember.hu/kapcsolat/',
  },
};

export default function KapcsolatPage() {
  return (
    <div className="kapcsolat-page">
      <PageHeroClient slug="kapcsolat" fallbackTitle="Kapcsolat" fallbackDesc="Vegye fel velünk a kapcsolatot — szívesen válaszolunk minden megkeresésre." />

      <div className="kapcsolat-content">
        <div className="container">
          <div className="kapcsolat-grid">

            <div className="kapcsolat-info-col">
              <div className="kapcsolat-card">
                <h2 className="kapcsolat-card-title">Az alapítvány adatai</h2>

                <div className="kapcsolat-item">
                  <div className="ki-icon">👤</div>
                  <div className="ki-body">
                    <div className="ki-label">Vezető</div>
                    <div className="ki-value">Medveczki Jánosné</div>
                  </div>
                </div>

                <div className="kapcsolat-item">
                  <div className="ki-icon">📍</div>
                  <div className="ki-body">
                    <div className="ki-label">Székhely</div>
                    <div className="ki-value">2194 Tura, Bartók Béla tér 3.</div>
                  </div>
                </div>

                <div className="kapcsolat-item">
                  <div className="ki-icon">🏠</div>
                  <div className="ki-body">
                    <div className="ki-label">Nappali foglalkoztató helye</div>
                    <div className="ki-value">2194 Tura, Tabán utca 44.</div>
                  </div>
                </div>

                <div className="kapcsolat-item">
                  <div className="ki-icon">✉️</div>
                  <div className="ki-body">
                    <div className="ki-label">E-mail</div>
                    <a href="mailto:info@mintatobbiember.hu" className="ki-value ki-link">
                      info@mintatobbiember.hu
                    </a>
                  </div>
                </div>

                <div className="kapcsolat-item">
                  <div className="ki-icon">✉️</div>
                  <div className="ki-body">
                    <div className="ki-label">Tóth-Antal Istvánné alapítványi titkár</div>
                    <a href="mailto:julitothne.ali@gmail.com" className="ki-value ki-link">
                      julitothne.ali@gmail.com
                    </a>
                  </div>
                </div>

                <div className="kapcsolat-item">
                  <div className="ki-icon">📞</div>
                  <div className="ki-body">
                    <div className="ki-label">Telefon</div>
                    <a href="tel:+36709439009" className="ki-value ki-link">
                      +36 (70) 943 9009
                    </a>
                  </div>
                </div>
              </div>

              <div className="kapcsolat-card kapcsolat-card-alt">
                <h2 className="kapcsolat-card-title">Pénzügyi adatok</h2>

                <div className="kapcsolat-item">
                  <div className="ki-icon">🏦</div>
                  <div className="ki-body">
                    <div className="ki-label">Adószám</div>
                    <div className="ki-value ki-mono ki-copyable">
                      18711516-1-13
                      <CopyButton text="18711516-1-13" />
                    </div>
                  </div>
                </div>

                <div className="kapcsolat-item">
                  <div className="ki-icon">💳</div>
                  <div className="ki-body">
                    <div className="ki-label">Bankszámlaszám</div>
                    <div className="ki-value ki-mono ki-copyable">
                      65900107-13031778
                      <CopyButton text="65900107-13031778" />
                    </div>
                  </div>
                </div>

                <div className="kapcsolat-tax-box">
                  <p className="kapcsolat-tax-title">Adója 1%-ával is támogathat minket!</p>
                  <p className="kapcsolat-tax-desc">
                    A nyilatkozaton az alábbi adatokat tüntesse fel:
                  </p>
                  <div className="kapcsolat-tax-data">
                    <span>Mint a többi ember Alapítvány</span>
                    <span>Adószám: 18711516-1-13</span>
                  </div>
                </div>
              </div>
            </div>

            <div className="kapcsolat-map-col">
              <div className="kapcsolat-card kapcsolat-map-card">
                <h2 className="kapcsolat-card-title">Térképen</h2>
                <div className="kapcsolat-map-wrap">
                  <iframe
                    src="https://www.openstreetmap.org/export/embed.html?bbox=19.5970%2C47.6085%2C19.6040%2C47.6125&layer=mapnik&marker=47.6105%2C19.6005"
                    width="100%"
                    height="100%"
                    style={{ border: 0 }}
                    allowFullScreen
                    loading="lazy"
                    title="Alapítvány székhelye — Tura, Bartók Béla tér 3."
                  />
                </div>
              </div>
            </div>

          </div>
        </div>
      </div>
    </div>
  );
}

import './globals.css';
import { Nunito } from 'next/font/google';
import ClientShell from '../components/layout/ClientShell';

const nunito = Nunito({
  subsets: ['latin'],
  weight: ['400', '600', '700', '800', '900'],
  display: 'swap',
  variable: '--font-nunito',
  preload: true,
});

const SITE_URL = process.env.NEXT_PUBLIC_SITE_URL || 'https://www.mintatobbiember.hu';
const SITE_NAME = 'Mint a többi ember Alapítvány';
const SITE_DESC = 'A turai székhelyű Mint a többi ember Alapítvány célja a fogyatékkal élő emberek társadalmi integrációjának elősegítése. Minden segítség esély!';

export const metadata = {
  metadataBase: new URL(SITE_URL),
  title: {
    default: SITE_NAME,
    template: `%s | ${SITE_NAME}`,
  },
  description: SITE_DESC,
  keywords: ['alapítvány', 'fogyatékkal élők', 'társadalmi integráció', 'Tura', 'Mint a többi ember', 'támogatás', 'programok'],
  authors: [{ name: SITE_NAME }],
  creator: SITE_NAME,
  publisher: SITE_NAME,
  robots: {
    index: true,
    follow: true,
    googleBot: { index: true, follow: true, 'max-image-preview': 'large' },
  },
  openGraph: {
    type: 'website',
    locale: 'hu_HU',
    url: SITE_URL,
    siteName: SITE_NAME,
    title: SITE_NAME,
    description: SITE_DESC,
    images: [{ url: '/og-image.jpg', width: 1200, height: 630, alt: SITE_NAME }],
  },
  twitter: {
    card: 'summary_large_image',
    title: SITE_NAME,
    description: SITE_DESC,
    images: ['/og-image.jpg'],
  },
  alternates: {
    canonical: SITE_URL,
  },
};

export default function RootLayout({ children }) {
  return (
    <html lang="hu" className={nunito.variable}>
      <head>
        <link rel="icon" href="/favicon.ico" sizes="any" />
        <link rel="apple-touch-icon" href="/apple-touch-icon.png" />
        <link rel="manifest" href="/manifest.json" />
        <meta name="theme-color" content="#3061c7" />
        <script
          type="application/ld+json"
          dangerouslySetInnerHTML={{ __html: JSON.stringify({
            '@context': 'https://schema.org',
            '@type': 'NGO',
            name: SITE_NAME,
            url: SITE_URL,
            description: SITE_DESC,
            address: {
              '@type': 'PostalAddress',
              streetAddress: 'Bartók Béla tér 3.',
              addressLocality: 'Tura',
              postalCode: '2194',
              addressCountry: 'HU',
            },
            contactPoint: {
              '@type': 'ContactPoint',
              telephone: '+36-70-943-9009',
              email: 'julitothne.ali@gmail.com',
              contactType: 'customer support',
              availableLanguage: 'Hungarian',
            },
            sameAs: [
              'https://eta-szov.hu/',
            ],
            taxID: '18711516-1-13',
            foundingLocation: { '@type': 'Place', name: 'Tura, Magyarország' },
          })}}
        />
      </head>
      <body>
        <a href="#main-content" className="skip-link">Ugrás a tartalomra</a>
        <ClientShell>{children}</ClientShell>
      </body>
    </html>
  );
}

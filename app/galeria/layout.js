const SITE_NAME = 'Mint a többi ember Alapítvány';
const SITE_URL = process.env.NEXT_PUBLIC_SITE_URL || 'https://www.mintatobbiember.hu';

export const metadata = {
  title: 'Galéria',
  description: 'Képek az alapítvány programjairól, rendezvényeiről és mindennapjairól.',
  alternates: { canonical: `${SITE_URL}/galeria/` },
  openGraph: {
    title: `Galéria | ${SITE_NAME}`,
    description: 'Képek az alapítvány programjairól, rendezvényeiről és mindennapjairól.',
    url: `${SITE_URL}/galeria/`,
    siteName: SITE_NAME,
    locale: 'hu_HU',
  },
};

export default function GaleriaLayout({ children }) {
  return children;
}

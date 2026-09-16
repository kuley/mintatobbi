const SITE_NAME = 'Mint a többi ember Alapítvány';
const SITE_URL = process.env.NEXT_PUBLIC_SITE_URL || 'https://www.mintatobbiember.hu';

export const metadata = {
  title: 'Impresszum',
  description: 'A Mint a többi ember Alapítvány impresszuma és jogi adatai.',
  alternates: { canonical: `${SITE_URL}/impresszum/` },
  openGraph: {
    title: `Impresszum | ${SITE_NAME}`,
    description: 'A Mint a többi ember Alapítvány impresszuma.',
    url: `${SITE_URL}/impresszum/`,
    siteName: SITE_NAME,
    locale: 'hu_HU',
  },
};

export default function ImpresszumLayout({ children }) {
  return children;
}

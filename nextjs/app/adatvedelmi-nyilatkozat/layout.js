const SITE_NAME = 'Mint a többi ember Alapítvány';
const SITE_URL = process.env.NEXT_PUBLIC_SITE_URL || 'https://www.mintatobbiember.hu';

export const metadata = {
  title: 'Adatvédelmi nyilatkozat',
  description: 'A Mint a többi ember Alapítvány adatvédelmi nyilatkozata és sütiszabályzata.',
  alternates: { canonical: `${SITE_URL}/adatvedelmi-nyilatkozat/` },
  openGraph: {
    title: `Adatvédelmi nyilatkozat | ${SITE_NAME}`,
    description: 'A Mint a többi ember Alapítvány adatvédelmi nyilatkozata.',
    url: `${SITE_URL}/adatvedelmi-nyilatkozat/`,
    siteName: SITE_NAME,
    locale: 'hu_HU',
  },
};

export default function AdatvedelmiLayout({ children }) {
  return children;
}

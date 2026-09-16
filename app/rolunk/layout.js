const SITE_NAME = 'Mint a többi ember Alapítvány';
const SITE_URL = process.env.NEXT_PUBLIC_SITE_URL || 'https://www.mintatobbiember.hu';

export const metadata = {
  title: 'Rólunk',
  description: 'Ismerd meg a Mint a többi ember Alapítványt! Küldetésünk a fogyatékkal élő emberek társadalmi integrációjának elősegítése Turán és környékén.',
  alternates: { canonical: `${SITE_URL}/rolunk/` },
  openGraph: {
    title: `Rólunk | ${SITE_NAME}`,
    description: 'Ismerd meg a Mint a többi ember Alapítványt és küldetésünket.',
    url: `${SITE_URL}/rolunk/`,
    siteName: SITE_NAME,
    locale: 'hu_HU',
  },
};

export default function RolunkLayout({ children }) {
  return children;
}

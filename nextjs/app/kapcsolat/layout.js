const SITE_NAME = 'Mint a többi ember Alapítvány';
const SITE_URL = process.env.NEXT_PUBLIC_SITE_URL || 'https://www.mintatobbiember.hu';

export const metadata = {
  title: 'Kapcsolat',
  description: 'Vegye fel velünk a kapcsolatot! Medveczki Jánosné vezető, székhely: 2194 Tura, Bartók Béla tér 3.',
  alternates: { canonical: `${SITE_URL}/kapcsolat/` },
  openGraph: {
    title: `Kapcsolat | ${SITE_NAME}`,
    description: 'Elérhetőségeink: cím, telefon, e-mail, adószám, bankszámlaszám.',
    url: `${SITE_URL}/kapcsolat/`,
    siteName: SITE_NAME,
    locale: 'hu_HU',
  },
};

export default function KapcsolatLayout({ children }) {
  return children;
}

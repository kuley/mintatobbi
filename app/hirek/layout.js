const SITE_NAME = 'Mint a többi ember Alapítvány';
const SITE_URL = process.env.NEXT_PUBLIC_SITE_URL || 'https://www.mintatobbiember.hu';

export const metadata = {
  title: 'Hírek',
  description: 'Alapítványunk legfrissebb hírei, programbeszámolói és közleményei.',
  alternates: { canonical: `${SITE_URL}/hirek/` },
  openGraph: {
    title: `Hírek | ${SITE_NAME}`,
    description: 'Alapítványunk legfrissebb hírei, programbeszámolói és közleményei.',
    url: `${SITE_URL}/hirek/`,
    siteName: SITE_NAME,
    locale: 'hu_HU',
  },
};

export default function HirekLayout({ children }) {
  return children;
}

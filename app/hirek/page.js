import HirekClient from './HirekClient';

const SITE_URL = process.env.NEXT_PUBLIC_SITE_URL || 'https://www.mintatobbiember.hu';

export const metadata = {
  title: 'Hírek',
  description: 'Alapítványunk legfrissebb hírei, programbeszámolói és közleményei.',
  alternates: { canonical: `${SITE_URL}/hirek/` },
  openGraph: {
    title: 'Hírek | Mint a többi ember Alapítvány',
    description: 'Alapítványunk legfrissebb hírei, programbeszámolói és közleményei.',
    url: `${SITE_URL}/hirek/`,
  },
};

export default function HirekPage() {
  return <HirekClient />;
}

const SITE_NAME = 'Mint a többi ember Alapítvány';
const SITE_URL = process.env.NEXT_PUBLIC_SITE_URL || 'https://www.mintatobbiember.hu';

export const metadata = {
  title: 'Beszámolók',
  description: 'Az alapítvány éves közhasznúsági és pénzügyi beszámolói letölthető PDF formátumban.',
  alternates: { canonical: `${SITE_URL}/beszamolok/` },
  openGraph: {
    title: `Beszámolók | ${SITE_NAME}`,
    description: 'Az alapítvány éves közhasznúsági és pénzügyi beszámolói letölthető PDF formátumban.',
    url: `${SITE_URL}/beszamolok/`,
    siteName: SITE_NAME,
    locale: 'hu_HU',
  },
};

export default function BeszamolokLayout({ children }) {
  return children;
}

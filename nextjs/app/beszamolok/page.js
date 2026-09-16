import BeszamolokClient from './BeszamolokClient';

const SITE_URL = process.env.NEXT_PUBLIC_SITE_URL || 'https://www.mintatobbiember.hu';

export const metadata = {
  title: 'Éves beszámolók',
  description: 'Alapítványunk működéséről és gazdálkodásáról évente közhasznúsági jelentést készítünk. Az éves beszámolók szabadon letölthetők.',
  alternates: { canonical: `${SITE_URL}/beszamolok/` },
  openGraph: {
    title: 'Éves beszámolók | Mint a többi ember Alapítvány',
    description: 'Alapítványunk közhasznúsági jelentései szabadon letölthetők.',
    url: `${SITE_URL}/beszamolok/`,
  },
};

export default function BeszamolokPage() {
  return <BeszamolokClient />;
}

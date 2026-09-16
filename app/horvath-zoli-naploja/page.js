import NaploClient from './NaploClient';

const SITE_URL = process.env.NEXT_PUBLIC_SITE_URL || 'https://www.mintatobbiember.hu';

export const metadata = {
  title: 'Horváth Zoli naplója',
  description: 'Horváth Zoltán személyes naplóbejegyzései — élmények, gondolatok, pillanatok az alapítvány mindennapjaiból.',
  alternates: { canonical: `${SITE_URL}/horvath-zoli-naploja/` },
  openGraph: {
    title: 'Horváth Zoli naplója | Mint a többi ember Alapítvány',
    description: 'Horváth Zoltán személyes naplóbejegyzései az alapítvány mindennapjaiból.',
    url: `${SITE_URL}/horvath-zoli-naploja/`,
  },
};

export default function NaploPage() {
  return <NaploClient />;
}

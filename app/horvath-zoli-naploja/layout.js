const SITE_NAME = 'Mint a többi ember Alapítvány';
const SITE_URL = process.env.NEXT_PUBLIC_SITE_URL || 'https://www.mintatobbiember.hu';

export const metadata = {
  title: 'Horváth Zoli naplója',
  description: 'Horváth Zoltán személyes naplóbejegyzései — élmények, gondolatok az alapítvány mindennapjaiból.',
  alternates: { canonical: `${SITE_URL}/horvath-zoli-naploja/` },
  openGraph: {
    title: `Horváth Zoli naplója | ${SITE_NAME}`,
    description: 'Horváth Zoltán személyes naplóbejegyzései az alapítvány mindennapjaiból.',
    url: `${SITE_URL}/horvath-zoli-naploja/`,
    siteName: SITE_NAME,
    locale: 'hu_HU',
  },
};

export default function NaploLayout({ children }) {
  return children;
}

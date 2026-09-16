import PageSectionsClient from './PageSectionsClient';

const SITE_URL = process.env.NEXT_PUBLIC_SITE_URL || 'https://www.mintatobbiember.hu';
const SITE_NAME = 'Mint a többi ember Alapítvány';

export const metadata = {
  title: { absolute: SITE_NAME },
  description: 'A turai Mint a többi ember Alapítvány fogyatékkal élő emberek társadalmi integrációját segíti programokkal, táborokkal és közösségi eseményekkel.',
  alternates: { canonical: `${SITE_URL}/` },
  openGraph: {
    title: SITE_NAME,
    description: 'Fogyatékkal élő emberek társadalmi integrációját segítő alapítvány Turán.',
    url: `${SITE_URL}/`,
    siteName: SITE_NAME,
    locale: 'hu_HU',
  },
};

export default function HomePage() {
  return <PageSectionsClient pageSlug="fooldal" />;
}

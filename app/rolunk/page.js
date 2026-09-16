import PageSectionsClient from '../PageSectionsClient';

const SITE_URL = process.env.NEXT_PUBLIC_SITE_URL || 'https://www.mintatobbiember.hu';

export const metadata = {
  title: 'Rólunk',
  description: 'A turai székhelyű Mint a többi ember Alapítvány célja a fogyatékkal élő emberek társadalmi integrációjának elősegítése.',
  alternates: { canonical: `${SITE_URL}/rolunk/` },
  openGraph: {
    title: 'Rólunk | Mint a többi ember Alapítvány',
    description: 'A turai székhelyű Mint a többi ember Alapítvány célja a fogyatékkal élő emberek társadalmi integrációjának elősegítése.',
    url: `${SITE_URL}/rolunk/`,
  },
};

export default function RolunkPage() {
  return <PageSectionsClient pageSlug="rolunk" />;
}

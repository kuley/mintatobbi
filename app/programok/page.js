import ProgramsSection from '../../components/sections/ProgramsSection';
import PageHeroClient from '../../components/sections/PageHeroClient';

const SITE_URL = process.env.NEXT_PUBLIC_SITE_URL || 'https://www.mintatobbiember.hu';

export const metadata = {
  title: 'Programok',
  description: 'Csatlakozz rendezvényeinkhez, táborainkhoz és közösségi programjainkhoz! Alapítványunk aktuális programjai és eseményei.',
  alternates: { canonical: `${SITE_URL}/programok/` },
  openGraph: {
    title: 'Programok | Mint a többi ember Alapítvány',
    description: 'Csatlakozz rendezvényeinkhez, táborainkhoz és közösségi programjainkhoz!',
    url: `${SITE_URL}/programok/`,
  },
};

export default function ProgramokPage() {
  return (
    <div style={{ paddingTop: '80px', background: '#f5f5f7', minHeight: '100vh' }}>
      <PageHeroClient slug="programok" fallbackTitle="Programjaink" fallbackDesc="Csatlakozz rendezvényeinkhez, táborainkhoz és közösségi programjainkhoz!" variant="page-hero-green" />
      <ProgramsSection section={{ id: 0, section_type: 'programs', settings: {} }} />
    </div>
  );
}

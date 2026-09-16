import PageHeroClient from '../../components/sections/PageHeroClient';
import TamogatasForm from './TamogatasForm';

export const metadata = {
  title: 'Támogatás',
  description: 'Támogasd a Mint a többi ember Alapítványt! Egyszeri vagy rendszeres adománnyal segítheted a fogyatékossággal élő fiatalok mindennapjait.',
  alternates: { canonical: 'https://www.mintatobbiember.hu/tamogatas/' },
  openGraph: {
    title: 'Támogatás | Mint a többi ember Alapítvány',
    description: 'Egyszeri vagy rendszeres adománnyal segítheted a fogyatékossággal élő fiatalok mindennapjait.',
    url: 'https://www.mintatobbiember.hu/tamogatas/',
  },
};

export default function TamogatasPage() {
  return (
    <div className="tamogatas-page">
      <PageHeroClient
        slug="tamogatas"
        fallbackTitle="Támogass minket!"
        fallbackDesc="Minden forint közelebb visz a célunkhoz — a fogyatékossággal élő fiatalok boldogabb mindennapjaihoz."
        variant="page-hero-orange"
      />
      <TamogatasForm />
    </div>
  );
}

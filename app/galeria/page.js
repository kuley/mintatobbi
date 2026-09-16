import GallerySection from '../../components/sections/GallerySection';
import PageHeroClient from '../../components/sections/PageHeroClient';

const SITE_URL = process.env.NEXT_PUBLIC_SITE_URL || 'https://www.mintatobbiember.hu';

export const metadata = {
  title: 'Galéria',
  description: 'Képek az alapítvány életéből — programok, táborok, közösségi események.',
  alternates: { canonical: `${SITE_URL}/galeria/` },
  openGraph: {
    title: 'Galéria | Mint a többi ember Alapítvány',
    description: 'Képek az alapítvány életéből — programok, táborok, közösségi események.',
    url: `${SITE_URL}/galeria/`,
  },
};

export default function GaleriaPage() {
  return (
    <>
      <PageHeroClient slug="galeria" fallbackTitle="Galéria" fallbackDesc="Képek az alapítvány életéből — programok, táborok, közösségi események." variant="page-hero-green" />
      <GallerySection section={{ settings: {} }} />
    </>
  );
}

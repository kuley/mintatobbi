import SearchPageClient from './SearchPageClient';

export const metadata = {
  title: 'Keresés',
  robots: { index: false },
};

export default function KeresesPage() {
  return <SearchPageClient />;
}

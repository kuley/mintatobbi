const SITE_NAME = 'Mint a többi ember Alapítvány';
const SITE_URL = process.env.NEXT_PUBLIC_SITE_URL || 'https://www.mintatobbiember.hu';

export const metadata = {
  title: 'Programok',
  description: 'Csatlakozz programjainkhoz! Természetvédelmi táborok, közösségi rendezvények, tanulmányutak fogyatékkal élő emberekkel.',
  alternates: { canonical: `${SITE_URL}/programok/` },
  openGraph: {
    title: `Programok | ${SITE_NAME}`,
    description: 'Csatlakozz programjainkhoz! Természetvédelmi táborok, közösségi rendezvények, tanulmányutak.',
    url: `${SITE_URL}/programok/`,
    siteName: SITE_NAME,
    locale: 'hu_HU',
  },
};

export default function ProgramokLayout({ children }) {
  return children;
}

import HeroSection from '../components/sections/HeroSection';
import PageHeroSection from '../components/sections/PageHeroSection';
import IntroSection from '../components/sections/IntroSection';
import HighlightSection from '../components/sections/HighlightSection';
import CampDetailSection from '../components/sections/CampDetailSection';
import OtherProgramsSection from '../components/sections/OtherProgramsSection';
import NewsSection from '../components/sections/NewsSection';
import SupportSection from '../components/sections/SupportSection';
import QuoteSection from '../components/sections/QuoteSection';
import ContactSection from '../components/sections/ContactSection';
import MissionSection from '../components/sections/MissionSection';
import GallerySection from '../components/sections/GallerySection';
import TextBlockSection from '../components/sections/TextBlockSection';
import ProgramsSection from '../components/sections/ProgramsSection';

const SECTION_MAP = {
  'hero': HeroSection,
  'page-hero': PageHeroSection,
  'intro': IntroSection,
  'programs-highlight': HighlightSection,
  'camp-detail': CampDetailSection,
  'other-programs': OtherProgramsSection,
  'news': NewsSection,
  'support': SupportSection,
  'quote': QuoteSection,
  'contact': ContactSection,
  'mission': MissionSection,
  'text-block': TextBlockSection,
  'gallery': GallerySection,
  'programs-list': ProgramsSection,
  'programs': ProgramsSection,
};

export default function SectionMapper({ sections }) {
  return (
    <>
      {sections.map((section) => {
        const Component = SECTION_MAP[section.section_type];
        if (!Component) return null;
        return <Component key={section.id} section={section} />;
      })}
    </>
  );
}

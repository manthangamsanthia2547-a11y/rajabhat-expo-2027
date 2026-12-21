import { WRAP_CLASS, routeLink } from '@/config/site'
import { useT } from '@/context/LanguageContext'
import { Btn } from '@/components/ui/Button'
import { SectionHead } from '@/components/ui/Common'
import { Hero, Highlights, NewsCard, RegistrationGrid, StatsBand } from '@/components/sections/HomeSections'

export function HomePage() {
  const t = useT()
  return (
    <>
      <Hero />
      <section className="border-b border-[#e8dfcf]/45 bg-cream py-11 lg:py-13">
        <div className={WRAP_CLASS}>
          <SectionHead center title={t('กิจกรรมภายในงาน', 'Event Highlights')} kicker="Event Highlights" />
          <Highlights />
        </div>
      </section>
      <section className="bg-[#fffdf9] py-13">
        <div className={WRAP_CLASS}>
          <SectionHead title={t('ข่าวสารประชาสัมพันธ์', 'News & Updates')} kicker="News & Updates">
            <Btn href={routeLink('news')} variant="outline">
              {t('ดูข่าวทั้งหมด', 'All news')}
            </Btn>
          </SectionHead>
          <div className="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            {Array.from({ length: 6 }).map((_, i) => (
              <NewsCard key={i} index={i} />
            ))}
          </div>
        </div>
      </section>
      <section className="border-t border-[#e8dfcf]/45 bg-cream py-13">
        <div className={WRAP_CLASS}>
          <SectionHead title={t('ร่วมเป็นส่วนหนึ่งของงาน', 'Be part of the Expo')} kicker="Registration">
            <Btn href={routeLink('register')} variant="outline">
              {t('ทุกประเภทการลงทะเบียน', 'All registration types')}
            </Btn>
          </SectionHead>
          <RegistrationGrid />
        </div>
      </section>
      <StatsBand />
    </>
  )
}

export default HomePage

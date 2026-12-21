import type { ReactNode } from 'react'
import { NAV_ITEMS, WRAP_CLASS, routeLink } from '@/config/site'
import { useT } from '@/context/LanguageContext'
import { Btn } from '@/components/ui/Button'
import { Diamond, Icon, Weave } from '@/components/ui/Icons'

export function PageLayout({
  page,
  description,
  children,
}: {
  page: string
  description?: string
  children: ReactNode
}) {
  const t = useT()
  const item = NAV_ITEMS.find((x) => x[0] === page)
  const title = item ? t(item[1], item[2]) : 'Design System'
  return (
    <>
      <section className="relative overflow-hidden border-b border-lilac/30 bg-hero-plum text-white">
        <Weave className="right-0 bottom-0 w-[320px] text-lilac opacity-25" />
        <div className={`${WRAP_CLASS} relative pt-7 pb-9 sm:pb-12`}>
          <nav aria-label={t('เส้นทางหน้า', 'Breadcrumb')} className="flex flex-wrap items-center gap-2 text-sm">
            <a
              href={routeLink('')}
              className="inline-flex min-h-11 items-center text-lilac underline decoration-lilac/50 underline-offset-4 transition-colors hover:text-white"
            >
              {t('หน้าแรก', 'Home')}
            </a>
            <Icon name="right" size={13} />
            <span>{title}</span>
          </nav>
          <p className="mb-2 flex items-center gap-2 text-sm font-bold tracking-widest text-sun uppercase">
            <Diamond size={15} />
            {item?.[2] || 'Expo UI Kit'}
          </p>
          <h1 className="text-[clamp(2rem,5vw,3.5rem)] leading-tight font-extrabold">{title}</h1>
          {description && <p className="mt-3 max-w-xl text-base leading-relaxed text-[#ece3f0]">{description}</p>}
        </div>
      </section>
      <div className={`${WRAP_CLASS} py-10 lg:py-13`}>{children}</div>
    </>
  )
}

export function SurveyBand() {
  const t = useT()
  return (
    <section className="border-t border-[#e3dbe6]/50 bg-[#f0f0e3]">
      <div className={`${WRAP_CLASS} flex flex-wrap items-center justify-between gap-4 py-7`}>
        <h2 className="font-bold">{t('แบบประเมินความพึงพอใจ', 'Event feedback')}</h2>
        <div className="flex flex-wrap gap-3">
          <Btn href={routeLink('')} variant="outline" icon="external">
            {t('สำหรับผู้เข้าร่วมงาน', 'Attendee survey')}
          </Btn>
          <Btn href={routeLink('')} variant="outline" icon="external">
            {t('สำหรับผู้ร่วมจัดนิทรรศการ', 'Exhibitor survey')}
          </Btn>
        </div>
      </div>
    </section>
  )
}

export default PageLayout

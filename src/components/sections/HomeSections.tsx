import { MEDIA, PANEL_CLASS, WRAP_CLASS, routeLink } from '@/config/site'
import { useT } from '@/context/LanguageContext'
import { Btn } from '@/components/ui/Button'
import { Img, SkeletonLines } from '@/components/ui/Common'
import { Icon, Weave } from '@/components/ui/Icons'

const highlightIcons = ['mic', 'flask', 'people', 'grad', 'trophy', 'star']
const regIcons = ['trophy', 'grad', 'people', 'flask']

export function Hero() {
  const t = useT()
  return (
    <section aria-label={t('แบนเนอร์หน้าแรก', 'Homepage banner')} className="relative bg-cream pb-4">
      <div className="relative w-full overflow-hidden bg-white">
        <div className="mx-auto max-w-[1920px]">
          <Img
            src={MEDIA.heroBanner}
            alt={t('แบนเนอร์ ราชภัฏเพื่อแผ่นดิน Rajabhat Expo 2027 13-16 กุมภาพันธ์ 2570', 'Rajabhat Expo 2027 Banner')}
            eager
            className="block h-auto w-full object-cover"
          />
        </div>
      </div>
      <div className="relative z-20 -mt-5 flex flex-wrap items-center justify-center gap-3.5 px-4 sm:-mt-7 lg:-mt-8">
        <Btn href={routeLink('register')} variant="gold" icon="" size="lg" pill>
          {t('ลงทะเบียนเข้าร่วมงาน ฟรี!', 'Register for Free')}
        </Btn>
        <Btn href={routeLink('schedule')} variant="white" icon="cal" size="lg" pill>
          {t('ดูกำหนดการ', 'View schedule')}
        </Btn>
        <Btn href={routeLink('about')} variant="white" icon="" size="lg" pill>
          {t('เกี่ยวกับงาน', 'About the Expo')}
        </Btn>
      </div>
    </section>
  )
}

export function Highlights() {
  const t = useT()
  return (
    <div className="grid grid-cols-2 gap-4 md:grid-cols-3 lg:grid-cols-6">
      {highlightIcons.map((icon, i) => (
        <div key={icon} className={`${PANEL_CLASS} card-soft-hover flex flex-col items-center px-4 py-6 text-center`}>
          <span className="mb-3.5 grid size-12 place-items-center rounded-full bg-[#f1eaf6] text-grape ring-1 ring-lilac/60">
            <Icon name={icon} size={24} />
          </span>
          <h3 className="text-base leading-snug font-bold">{t(`กิจกรรมไฮไลต์ 0${i + 1}`, `Highlight 0${i + 1}`)}</h3>
          <p className="mt-1 text-xs font-semibold text-orchid">{t('หัวข้อย่อย (รอข้อมูล)', 'Subtitle placeholder')}</p>
          <SkeletonLines lines={2} className="mt-3 w-full" />
        </div>
      ))}
    </div>
  )
}

export function NewsCard({ index }: { index: number }) {
  const t = useT()
  return (
    <article className={`${PANEL_CLASS} card-soft-hover flex min-w-0 flex-col overflow-hidden`}>
      <a href={routeLink(`news/${index + 1}`)} className="block overflow-hidden bg-[#ece8ee]">
        <div className="flex aspect-[1.9] w-full flex-col items-center justify-center gap-2 text-muted transition-transform duration-300 ease-out hover:scale-[1.02]">
          <Icon name="photo" size={26} />
          <span className="text-xs font-medium">{t(`ภาพข่าวประชาสัมพันธ์ 0${index + 1}`, `News image 0${index + 1}`)}</span>
        </div>
      </a>
      <div className="flex flex-1 flex-col p-5 sm:p-6">
        <div className="mb-2.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-muted">
          <span className="rounded-full bg-[#f1eaf6] px-3 py-1 font-bold text-grape">{t('หมวดหมู่', 'Category')}</span>
          <span>{t('วว/ดด/ปปปป', 'DD/MM/YYYY')}</span>
        </div>
        <h3 className="text-[18px] leading-snug font-bold">
          <a className="transition-colors duration-200 hover:text-grape" href={routeLink(`news/${index + 1}`)}>
            {t(`หัวข้อข่าวประชาสัมพันธ์ 0${index + 1}`, `News headline placeholder 0${index + 1}`)}
          </a>
        </h3>
        <SkeletonLines lines={2} className="mt-3" />
        <div className="mt-auto flex flex-wrap items-center justify-between gap-2 pt-4">
          <span className="text-xs text-muted">{t('รอใส่รายละเอียดข่าว', 'Pending content')}</span>
          <a
            href={routeLink(`news/${index + 1}`)}
            className="inline-flex min-h-11 items-center gap-2 rounded-full px-3 text-sm font-bold text-grape transition-all duration-200 hover:bg-cream"
          >
            {t('อ่านเพิ่มเติม', 'Read more')} <Icon name="arrow" size={16} />
          </a>
        </div>
      </div>
    </article>
  )
}

export function RegistrationGrid() {
  const t = useT()
  return (
    <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
      {regIcons.map((icon, i) => (
        <article key={icon} className={`${PANEL_CLASS} card-soft-hover flex flex-col p-6`}>
          <span className="mb-4 grid size-12 place-items-center rounded-full bg-[#f1eaf6] text-orchid ring-1 ring-lilac/60">
            <Icon name={icon} />
          </span>
          <h3 className="text-lg font-bold">{t(`ประเภทการลงทะเบียน 0${i + 1}`, `Registration type 0${i + 1}`)}</h3>
          <SkeletonLines lines={3} className="mt-3 mb-5" />
          <div className="mt-auto">
            <span className="inline-block rounded-full bg-[#f1eaf6] px-3.5 py-1 text-xs font-bold text-orchid">
              {t('สถานะการรับสมัคร', 'Registration status')}
            </span>
            <div className="mt-3.5">
              <Btn href={routeLink('register')} variant="outline">
                {t('ไปยังระบบลงทะเบียน', 'Open registration')}
              </Btn>
            </div>
          </div>
        </article>
      ))}
    </div>
  )
}

export function StatsBand() {
  const t = useT()
  const labels = [
    ['รายการสถิติ 01', 'Metric 01'],
    ['รายการสถิติ 02', 'Metric 02'],
    ['รายการสถิติ 03', 'Metric 03'],
    ['รายการสถิติ 04', 'Metric 04'],
  ]
  return (
    <section className="relative overflow-hidden bg-plum-glow py-12 text-white">
      <Weave className="top-0 right-0 w-[400px] text-lilac opacity-15" />
      <div className={`${WRAP_CLASS} relative`}>
        <div className="mb-7 flex flex-wrap items-center justify-between gap-3">
          <div>
            <p className="mb-1 text-sm font-bold tracking-widest text-lilac uppercase">Event Statistics</p>
            <h2 className="text-2xl font-bold">{t('สถิติผู้เข้าร่วมงาน', 'Registration statistics')}</h2>
          </div>
          <Btn href={routeLink('statistics')} variant="light">
            {t('ดูสถิติทั้งหมด', 'View full statistics')}
          </Btn>
        </div>
        <div className="grid grid-cols-2 gap-4 lg:grid-cols-4">
          {labels.map(([th, eng]) => (
            <div
              key={th}
              className="rounded-[18px] border border-white/10 bg-white/[0.03] px-5 py-4 backdrop-blur-[2px]"
            >
              <div className="font-display text-4xl text-sun">—</div>
              <p className="mt-2 text-sm text-[#ece3f0]">{t(th, eng)}</p>
            </div>
          ))}
        </div>
        <p className="mt-5 text-sm text-[#ece3f0]">
          {t('พื้นที่แสดงข้อมูลสถิติผู้เข้าร่วมงาน (รอเชื่อมต่อข้อมูลจริง)', 'Placeholder for official event statistics')}
        </p>
      </div>
    </section>
  )
}

export default Hero

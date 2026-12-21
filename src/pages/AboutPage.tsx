import { MEDIA, PANEL_CLASS } from '@/config/site'
import { useT } from '@/context/LanguageContext'
import { PageLayout } from '@/components/layout/PageLayout'
import { Img, SectionHead, SkeletonLines } from '@/components/ui/Common'
import { Icon } from '@/components/ui/Icons'

const venues = [
  ['NRRU หอประชุมราชภัฏรังสฤษฏ์', 'นิทรรศการ นโยบาย ความรู้ และความร่วมมือ'],
  ['เซ็นทรัล โคราช (ลานโปรโมชัน)', 'ตลาดสร้างสรรค์ สินค้า นวัตกรรม และคนรุ่นใหม่'],
  ['ลานอนุสาวรีย์ท้าวสุรนารี', 'หัวใจวัฒนธรรมของเมือง การแสดงศิลปวัฒนธรรม และความภาคภูมิใจท้องถิ่น'],
]

export function AboutPage() {
  const t = useT()
  return (
    <PageLayout page="about" description={t('โครงร่างหน้าข้อมูลเกี่ยวกับงาน (รอใส่ข้อมูลจริง)', 'About the event layout')}>
      <div className="grid gap-7 lg:grid-cols-[1.2fr_1fr]">
        <div>
          <SectionHead title={t('ความเป็นมาของงาน', 'About the Expo')} kicker="Overview" />
          <SkeletonLines lines={6} />
        </div>
        <Img
          src={MEDIA.heroBanner}
          alt={t('แบนเนอร์ราชภัฏเพื่อแผ่นดิน 2027', 'Rajabhat Expo 2027 banner')}
          className="w-full rounded-[22px] object-cover shadow-[0_12px_30px_-8px_rgba(42,20,48,0.14)]"
        />
      </div>
      <div className="mt-10">
        <SectionHead title={t('พื้นที่จัดงานหลัก', 'Event Venues')} kicker="Venues" />
        <div className="grid gap-4 md:grid-cols-3">
          {venues.map(([title, desc]) => (
            <div key={title} className={`${PANEL_CLASS} p-6`}>
              <span className="mb-3 inline-grid size-10 place-items-center rounded-full bg-[#f1eaf6] text-grape ring-1 ring-lilac/60">
                <Icon name="pin" size={18} />
              </span>
              <h3 className="font-bold">{title}</h3>
              <p className="mt-2 text-sm leading-relaxed text-muted">{desc}</p>
            </div>
          ))}
        </div>
      </div>
    </PageLayout>
  )
}

export default AboutPage

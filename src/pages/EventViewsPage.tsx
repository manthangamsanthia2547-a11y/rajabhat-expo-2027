import { useState } from 'react'
import { PANEL_CLASS } from '@/config/site'
import { useT } from '@/context/LanguageContext'
import { PageLayout } from '@/components/layout/PageLayout'
import { Img, Search, Select, SkeletonLines } from '@/components/ui/Common'

export function EventViewsPage({ page }: { page: 'schedule' | 'conference' | 'exhibition' }) {
  const t = useT()
  const [day, setDay] = useState(0)
  const [q, setQ] = useState('')
  const [cat, setCat] = useState('')
  const days = [
    t('ทุกวันที่จัดงาน', 'All dates'),
    t('13 ก.พ. 2570', '13 Feb 2027'),
    t('14 ก.พ. 2570', '14 Feb 2027'),
    t('15 ก.พ. 2570', '15 Feb 2027'),
    t('16 ก.พ. 2570', '16 Feb 2027'),
  ]

  return (
    <PageLayout
      page={page}
      description={t('โครงร่างหน้าแสดงรายการกิจกรรม (รอใส่ข้อมูลจริง)', 'Wireframe layout for event items (pending content)')}
    >
      <div className="mb-5 flex flex-wrap gap-2.5" aria-label={t('เลือกวันจัดงาน', 'Select event day')}>
        {days.map((label, i) => (
          <button
            key={label}
            aria-pressed={day === i}
            onClick={() => setDay(i)}
            className={'btn-soft min-h-11 rounded-full px-5 text-sm ' + (day === i ? 'btn-primary' : 'btn-outline')}
          >
            {label}
          </button>
        ))}
      </div>
      <div className={`${PANEL_CLASS} mb-6 flex flex-col gap-4 p-5 sm:flex-row`}>
        <Search value={q} set={setQ} />
        <Select value={cat} set={setCat} options={[t('หมวดหมู่ที่ 1', 'Category 1'), t('หมวดหมู่ที่ 2', 'Category 2')]} />
      </div>
      <div
        className={
          page === 'exhibition' ? 'grid gap-4 lg:grid-cols-2' : 'space-y-4 border-l border-lilac/70 pl-4 sm:pl-6'
        }
      >
        {Array.from({ length: 4 }).map((_, i) => (
          <article
            key={i}
            className={`${PANEL_CLASS} overflow-hidden ${page === 'exhibition' ? '' : 'sm:grid sm:grid-cols-[150px_1fr]'}`}
          >
            {page === 'exhibition' && <Img className="aspect-[3] w-full rounded-t-[22px]" />}
            <div className="p-5 text-sm font-bold text-grape">{t('09:00 – 10:30 น.', '09:00 – 10:30')}</div>
            <div className="min-w-0 px-5 pb-5 sm:pt-5">
              <span className="mb-2 inline-block rounded-full bg-[#f1eaf6] px-3 py-1 text-xs font-bold text-orchid">
                {t('หมวดหมู่', 'Category')}
              </span>
              <h3 className="text-lg font-bold">
                {t(`หัวข้อกิจกรรม 0${i + 1} (รอใส่ข้อมูล)`, `Session title placeholder 0${i + 1}`)}
              </h3>
              <SkeletonLines lines={2} className="mt-3" />
            </div>
          </article>
        ))}
      </div>
    </PageLayout>
  )
}

export default EventViewsPage

import { useState } from 'react'
import { PANEL_CLASS } from '@/config/site'
import { useT } from '@/context/LanguageContext'
import { PageLayout } from '@/components/layout/PageLayout'
import { Img, Search, SkeletonLines } from '@/components/ui/Common'

export function SpeakersPage() {
  const t = useT()
  const [q, setQ] = useState('')
  return (
    <PageLayout
      page="speakers"
      description={t('โครงร่างรายชื่อวิทยากรและผู้ทรงคุณวุฒิ (รอใส่ข้อมูลจริง)', 'Speakers directory layout')}
    >
      <div className={`${PANEL_CLASS} mb-6 p-5`}>
        <Search value={q} set={setQ} />
      </div>
      <div className="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
        {Array.from({ length: 4 }).map((_, i) => (
          <article key={i} className={`${PANEL_CLASS} card-soft-hover overflow-hidden`}>
            <Img className="aspect-[1.2] w-full" />
            <div className="p-5 sm:p-6">
              <h2 className="text-lg font-bold">{t(`วิทยากรท่านที่ 0${i + 1}`, `Speaker 0${i + 1}`)}</h2>
              <p className="mt-1 text-sm text-muted">{t('ตำแหน่ง / หน่วยงาน (รอใส่ข้อมูล)', 'Position / Organization')}</p>
              <SkeletonLines lines={2} className="mt-3" />
            </div>
          </article>
        ))}
      </div>
    </PageLayout>
  )
}

export default SpeakersPage

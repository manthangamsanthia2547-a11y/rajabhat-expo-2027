import { useState } from 'react'
import { PANEL_CLASS, routeLink } from '@/config/site'
import { useT } from '@/context/LanguageContext'
import { PageLayout } from '@/components/layout/PageLayout'
import { Btn } from '@/components/ui/Button'
import { Search, Select, SkeletonLines } from '@/components/ui/Common'
import { Icon } from '@/components/ui/Icons'

export function DocumentsPage() {
  const t = useT()
  const [q, setQ] = useState('')
  const [cat, setCat] = useState('')
  return (
    <PageLayout
      page="documents"
      description={t('โครงร่างหน้าเอกสารและแบบฟอร์มดาวน์โหลด (รอใส่ข้อมูลจริง)', 'Documents layout')}
    >
      <div className={`${PANEL_CLASS} mb-5 flex flex-col gap-4 p-5 sm:flex-row`}>
        <Search value={q} set={setQ} />
        <Select value={cat} set={setCat} options={[t('เอกสารทั่วไป', 'General'), t('แบบฟอร์ม', 'Forms')]} />
      </div>
      <ul className={`${PANEL_CLASS} divide-y divide-[#e3dbe6]/70`}>
        {Array.from({ length: 4 }).map((_, i) => (
          <li key={i} className="flex flex-wrap items-center gap-4 p-5">
            <span className="grid size-11 shrink-0 place-items-center rounded-[14px] bg-[#f1eaf6] text-grape ring-1 ring-lilac/60">
              <Icon name="file" />
            </span>
            <div className="min-w-[180px] flex-1">
              <p className="text-xs font-medium text-muted">{t('หมวดหมู่เอกสาร · วว/ดด/ปปปป', 'Document category')}</p>
              <h2 className="mt-1 font-bold">{t(`เอกสารดาวน์โหลด 0${i + 1} (รอใส่ข้อมูล)`, `Document placeholder 0${i + 1}`)}</h2>
              <SkeletonLines lines={1} className="mt-2 max-w-md" />
            </div>
            <div className="flex flex-wrap gap-2.5">
              <Btn href={routeLink('documents')} variant="outline" icon="external">
                {t('เปิดดู', 'Open')}
              </Btn>
              <Btn href={routeLink('documents')} variant="dark" icon="down">
                {t('ดาวน์โหลด', 'Download')}
              </Btn>
            </div>
          </li>
        ))}
      </ul>
    </PageLayout>
  )
}

export default DocumentsPage

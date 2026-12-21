import { useState } from 'react'
import { PANEL_CLASS, routeLink } from '@/config/site'
import { useT } from '@/context/LanguageContext'
import { PageLayout } from '@/components/layout/PageLayout'
import { NewsCard } from '@/components/sections/HomeSections'
import { Btn } from '@/components/ui/Button'
import { Img, Search, Select, SkeletonLines } from '@/components/ui/Common'

export function NewsPage({ id }: { id?: string }) {
  const t = useT()
  const [q, setQ] = useState('')
  const [cat, setCat] = useState('')

  if (id) {
    return (
      <PageLayout page="news">
        <article className={`${PANEL_CLASS} mx-auto max-w-4xl overflow-hidden`}>
          <Img className="aspect-[2.1] w-full" />
          <div className="p-6 sm:p-8">
            <p className="text-sm font-bold text-muted">{t('หมวดหมู่ · วว/ดด/ปปปป', 'Category · DD/MM/YYYY')}</p>
            <h2 className="mt-3 text-2xl font-extrabold sm:text-3xl">
              {t(`หัวข้อข่าวประชาสัมพันธ์ #${id} (รอใส่ข้อมูล)`, `News article #${id} placeholder`)}
            </h2>
            <SkeletonLines lines={5} className="mt-5" />
            <div className="mt-7 flex flex-wrap gap-3">
              <Btn variant="outline" href={routeLink('news')} icon="left">
                {t('กลับหน้าข่าวสาร', 'Back to news')}
              </Btn>
            </div>
          </div>
        </article>
      </PageLayout>
    )
  }

  return (
    <PageLayout page="news" description={t('โครงร่างหน้าข่าวสารและประกาศ (รอใส่ข้อมูลจริง)', 'News and announcements layout')}>
      <div className={`${PANEL_CLASS} mb-6 flex flex-col gap-4 p-5 sm:flex-row`}>
        <Search value={q} set={setQ} />
        <Select value={cat} set={setCat} options={[t('ประชาสัมพันธ์', 'PR'), t('ประกาศ', 'Announcement')]} />
      </div>
      <div className="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
        {Array.from({ length: 6 }).map((_, i) => (
          <NewsCard key={i} index={i} />
        ))}
      </div>
    </PageLayout>
  )
}

export default NewsPage

import { PANEL_CLASS } from '@/config/site'
import { useT } from '@/context/LanguageContext'
import { PageLayout } from '@/components/layout/PageLayout'

export function StatisticsPage() {
  const t = useT()
  return (
    <PageLayout page="statistics" description={t('โครงร่างหน้าสถิติผู้เข้าร่วมงาน (รอใส่ข้อมูลจริง)', 'Statistics layout')}>
      <div className="grid grid-cols-2 gap-4 lg:grid-cols-4">
        {Array.from({ length: 4 }).map((_, i) => (
          <div key={i} className={`${PANEL_CLASS} p-5`}>
            <p className="font-display text-3xl text-royal">—</p>
            <p className="mt-2 text-sm text-muted">{t(`ตัวชี้วัดที่ 0${i + 1}`, `Metric 0${i + 1}`)}</p>
          </div>
        ))}
      </div>
      <div className="mt-6 grid gap-4 lg:grid-cols-2">
        {Array.from({ length: 2 }).map((_, i) => (
          <section key={i} className={`${PANEL_CLASS} p-6`}>
            <h2 className="mb-4 text-lg font-extrabold">{t(`กราฟสถิติ 0${i + 1} (รอข้อมูล)`, `Chart placeholder 0${i + 1}`)}</h2>
            {[75, 55, 40].map((w, j) => (
              <div key={j} className="mb-3.5">
                <div className="mb-1.5 flex justify-between text-xs text-muted">
                  <span>{t(`รายการ 0${j + 1}`, `Item 0${j + 1}`)}</span>
                  <span>—</span>
                </div>
                <div className="h-2.5 rounded-full bg-cream">
                  <div className="h-full rounded-full bg-royal/30" style={{ width: `${w}%` }} />
                </div>
              </div>
            ))}
          </section>
        ))}
      </div>
    </PageLayout>
  )
}

export default StatisticsPage

import { FIELD_CLASS, PANEL_CLASS } from '@/config/site'
import { useT } from '@/context/LanguageContext'
import { PageLayout } from '@/components/layout/PageLayout'
import { Icon } from '@/components/ui/Icons'

export function ServicePage({ login = false }: { login?: boolean }) {
  const t = useT()
  return (
    <PageLayout
      page={login ? 'login' : 'certificates'}
      description={
        login
          ? t('โครงร่างหน้าเข้าสู่ระบบสมาชิก (รอเชื่อมต่อระบบ)', 'Member login layout')
          : t('โครงร่างหน้าค้นหาใบประกาศนียบัตร (รอเชื่อมต่อระบบ)', 'Certificate lookup layout')
      }
    >
      <div className={`${PANEL_CLASS} mx-auto max-w-xl p-6 sm:p-8`}>
        <div className="mb-4 grid size-12 place-items-center rounded-full bg-[#f1eaf6] text-orchid ring-1 ring-lilac/60">
          <Icon name={login ? 'people' : 'trophy'} size={24} />
        </div>
        <h2 className="text-xl font-bold">
          {login ? t('ระบบสมาชิก', 'Member portal') : t('ค้นหาใบประกาศนียบัตร', 'Certificate search')}
        </h2>
        <div className="mt-5 grid gap-3.5">
          <label className="grid gap-2 text-sm font-bold">
            {login ? t('อีเมล / ชื่อผู้ใช้', 'Email / Username') : t('ชื่อ–นามสกุล', 'First or last name')}
            <input placeholder={t('กรอกข้อมูลที่นี่…', 'Enter value…')} className={FIELD_CLASS} />
          </label>
          <button type="button" className="btn-soft btn-primary min-h-[48px] rounded-[20px] px-6 py-3 text-sm">
            <Icon name={login ? 'arrow' : 'search'} size={18} />
            {login ? t('เข้าสู่ระบบ', 'Sign in') : t('ค้นหา', 'Search')}
          </button>
        </div>
      </div>
    </PageLayout>
  )
}

export default ServicePage

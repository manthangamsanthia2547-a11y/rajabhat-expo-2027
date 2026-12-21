import { useEffect, useState } from 'react'
import { MEDIA, NAV_ITEMS, routeLink } from '@/config/site'
import { useT } from '@/context/LanguageContext'
import { Img } from '@/components/ui/Common'
import { Icon } from '@/components/ui/Icons'

export function Header({ page, en, setEn }: { page: string; en: boolean; setEn: (v: boolean) => void }) {
  const t = useT()
  const [open, setOpen] = useState(false)
  useEffect(() => setOpen(false), [page])

  const languages = (
    <div
      className="ml-2 flex shrink-0 items-center gap-0.5 rounded-full bg-[#f1ebf4] p-1"
      aria-label={t('ภาษา', 'Language')}
    >
      {['TH', 'EN'].map((x, i) => (
        <button
          key={x}
          type="button"
          aria-pressed={en === !!i}
          onClick={() => setEn(!!i)}
          className={
            'min-h-9 min-w-9 rounded-full px-3 text-[13px] font-bold transition-all duration-200 ' +
            (en === !!i ? 'bg-plum text-white shadow-sm' : 'text-plum/75 hover:text-plum')
          }
        >
          {x}
        </button>
      ))}
    </div>
  )

  const desktopLinks = NAV_ITEMS.slice(0, 11).map(([id, th, eng]) => (
    <a
      key={id}
      href={routeLink(id)}
      aria-current={page === id ? 'page' : undefined}
      className={
        'flex min-h-11 items-center rounded-full px-3.5 text-[14.5px] font-semibold whitespace-nowrap transition-all duration-200 ' +
        (page === id ? 'bg-lilac/30 text-grape' : 'text-plum/85 hover:bg-[#f1ebf4] hover:text-grape')
      }
    >
      {t(th, eng)}
    </a>
  ))

  return (
    <header className="sticky top-0 z-30 bg-cream/85 px-3 py-4 backdrop-blur-md sm:px-6 lg:px-8">
      <a
        href="#main"
        className="sr-only focus:not-sr-only focus:absolute focus:top-2 focus:left-2 focus:z-50 focus:rounded-full focus:bg-plum focus:px-4 focus:py-2.5 focus:text-white"
      >
        {t('ข้ามไปยังเนื้อหา', 'Skip to content')}
      </a>
      <div className="mx-auto flex max-w-[1520px] items-center justify-center">
        <div className="flex items-center gap-2.5 rounded-full border border-[#e3dbe6]/80 bg-white/96 px-5 py-2.5 shadow-[0_10px_30px_-8px_rgba(42,20,48,0.13)]">
          <a
            aria-label={t('หน้าแรก', 'Home')}
            href={routeLink('')}
            className="inline-flex shrink-0 items-center gap-2.5 rounded-full py-1 pr-3 pl-1.5 text-base font-bold text-plum transition-colors duration-200 hover:text-grape xl:border-r xl:border-plum/10 xl:pr-4"
          >
            <Img src={MEDIA.logoNrru} alt="NRRU" eager className="h-7 w-6 object-contain" />
            <span className="font-display tracking-tight">Rajabhat Expo 2027</span>
          </a>

          <nav aria-label={t('เมนูหลัก', 'Main navigation')} className="hidden items-center gap-1 xl:flex">
            {desktopLinks}
            {languages}
          </nav>

          <button
            type="button"
            className="grid size-10 place-items-center rounded-full bg-cream text-plum transition-all duration-200 hover:bg-[#ebe2f0] active:scale-95 xl:hidden"
            aria-expanded={open}
            aria-controls="mobile-nav"
            aria-label={open ? t('ปิดเมนู', 'Close menu') : t('เปิดเมนู', 'Open menu')}
            onClick={() => setOpen(!open)}
          >
            <Icon name={open ? 'close' : 'menu'} size={20} />
          </button>
        </div>
      </div>

      {open && (
        <nav
          id="mobile-nav"
          aria-label={t('เมนูหลัก', 'Main navigation')}
          className="mx-auto mt-2.5 max-h-[75vh] max-w-[1440px] overflow-auto rounded-[24px] border border-white/85 bg-white/96 p-4 shadow-[0_18px_40px_-10px_rgba(42,20,48,0.22)] backdrop-blur-md xl:hidden"
          onKeyDown={(e) => {
            if (e.key === 'Escape') {
              setOpen(false)
              document.querySelector<HTMLButtonElement>('button[aria-controls="mobile-nav"]')?.focus()
            }
          }}
        >
          <div
            className="grid grid-cols-2 gap-1.5"
            onClick={(e) => {
              if ((e.target as HTMLElement).closest('a')) setOpen(false)
            }}
          >
            {desktopLinks}
            <div className="col-span-2 mt-2 flex items-center justify-between border-t border-plum/10 pt-3">
              <span className="text-xs font-semibold text-muted">{t('เลือกภาษา', 'Language')}</span>
              {languages}
            </div>
          </div>
        </nav>
      )}
    </header>
  )
}

export default Header

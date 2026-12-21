import { useState, type ReactNode } from 'react'
import { FIELD_CLASS } from '@/config/site'
import { useT } from '@/context/LanguageContext'
import { Diamond, Icon } from './Icons'

export function Img({
  src,
  alt = '',
  className = '',
  eager = false,
}: {
  src?: string
  alt?: string
  className?: string
  eager?: boolean
}) {
  const [broken, setBroken] = useState('')
  const t = useT()
  return !src || broken === src ? (
    <div
      className={
        'flex min-h-20 flex-col items-center justify-center gap-2 bg-[#f1ebe0] px-3 text-center text-xs font-medium text-muted ' +
        className
      }
    >
      <Icon name="photo" size={22} />
      <span>{t('พื้นที่สำหรับรูปภาพ', 'Image placeholder')}</span>
    </div>
  ) : (
    <img
      src={src}
      alt={alt}
      loading={eager ? 'eager' : 'lazy'}
      onError={() => setBroken(src)}
      className={className}
    />
  )
}

export function SkeletonLines({ lines = 2, className = '' }: { lines?: number; className?: string }) {
  return (
    <div aria-hidden="true" className={'space-y-2 ' + className}>
      {Array.from({ length: lines }).map((_, i) => (
        <div key={i} className={'h-2.5 rounded-full bg-[#ece4d6] ' + (i === lines - 1 ? 'w-2/3' : 'w-full')} />
      ))}
    </div>
  )
}

export function SectionHead({
  title,
  kicker,
  children,
  center = false,
}: {
  title: string
  kicker: string
  children?: ReactNode
  center?: boolean
}) {
  return (
    <div className={'mb-7 ' + (center ? 'text-center' : 'flex flex-wrap items-end justify-between gap-4')}>
      <div>
        <div
          className={
            'mb-2 flex items-center gap-2.5 text-sm font-bold tracking-[.14em] text-[#77541f] uppercase ' +
            (center ? 'justify-center' : '')
          }
        >
          <Diamond size={17} />
          {kicker}
          {center && <Diamond size={17} />}
        </div>
        <h2 className="text-[clamp(1.65rem,3vw,2.5rem)] leading-tight font-extrabold">{title}</h2>
      </div>
      {children}
    </div>
  )
}

export function Search({ value, set }: { value: string; set: (q: string) => void }) {
  const t = useT()
  return (
    <label className="block min-w-0 flex-1 text-sm font-bold">
      <span className="mb-1.5 block">{t('ค้นหา', 'Search')}</span>
      <span className="relative block">
        <span className="pointer-events-none absolute top-1/2 left-3.5 -translate-y-1/2 text-muted">
          <Icon name="search" size={18} />
        </span>
        <input
          type="search"
          value={value}
          onChange={(e) => set(e.target.value)}
          placeholder={t('พิมพ์คำค้น…', 'Enter a keyword…')}
          className={FIELD_CLASS + ' pl-11'}
        />
      </span>
    </label>
  )
}

export function Select({ value, set, options }: { value: string; set: (v: string) => void; options: string[] }) {
  const t = useT()
  return (
    <label className="block min-w-0 text-sm font-bold">
      <span className="mb-1.5 block">{t('หมวดหมู่', 'Category')}</span>
      <select value={value} onChange={(e) => set(e.target.value)} className={FIELD_CLASS + ' sm:min-w-[180px]'}>
        <option value="">{t('ทั้งหมด', 'All categories')}</option>
        {options.map((c) => (
          <option key={c} value={c}>
            {c}
          </option>
        ))}
      </select>
    </label>
  )
}

export default SectionHead

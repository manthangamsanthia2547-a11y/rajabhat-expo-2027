import { MEDIA, SITE, WRAP_CLASS, routeLink } from '@/config/site'
import { useT } from '@/context/LanguageContext'
import { Img } from '@/components/ui/Common'
import { Icon, Weave } from '@/components/ui/Icons'

function BrandMark() {
  return (
    <div className="flex shrink-0 items-center gap-2.5">
      <span className="font-display text-[32px] leading-none tracking-[-.05em] text-gold italic">2027</span>
      <span className="font-display text-[14px] leading-[1.15] font-semibold text-white">
        Rajabhat
        <br />
        Expo
      </span>
      <span className="ml-1 border-l border-white/20 pl-2.5">
        <Img src={MEDIA.logoNrru} alt="NRRU" eager className="h-10 w-8 object-contain" />
      </span>
    </div>
  )
}

export function Footer() {
  const t = useT()
  return (
    <footer className="relative overflow-hidden border-t border-gold/25 bg-[#0b1836] text-white">
      <Weave className="right-0 bottom-0 w-[380px] text-gold opacity-15" />
      <div className={`${WRAP_CLASS} relative grid gap-7 py-11 sm:grid-cols-2 lg:grid-cols-[1.05fr_0.9fr_1.15fr_auto]`}>
        <div>
          <BrandMark />
          <p className="mt-4 font-bold">{t(SITE.titleTH, SITE.titleEN)}</p>
          <p className="mt-2 text-sm leading-relaxed text-[#dce2ef]">
            {t('พื้นที่สำหรับคำอธิบายภาพรวมและคำขวัญการจัดงาน', 'Placeholder for event tagline and summary')}
          </p>
        </div>
        <div>
          <h2 className="mb-3 font-bold text-gold">{t('ข้อมูลการจัดงาน', 'Event Information')}</h2>
          <p className="mb-2 flex gap-2 text-sm">
            <Icon name="cal" size={17} />
            {t(SITE.dateTH, SITE.dateEN)}
          </p>
          <p className="flex gap-2 text-sm leading-relaxed">
            <Icon name="pin" size={17} />
            <span>
              {t('NRRU · เซ็นทรัล โคราช', 'NRRU · Central Korat')}
              <br />
              {t('ลานอนุสาวรีย์ท้าวสุรนารี', 'Thao Suranari Monument')}
            </span>
          </p>
        </div>
        <div>
          <h2 className="mb-3 font-bold text-gold">{t('ติดต่อเรา', 'Contact Us')}</h2>
          <p className="text-sm text-[#dce2ef]">{t('เว็บไซต์: รอใส่ลิงก์', 'Website: Pending')}</p>
          <p className="mt-1.5 text-sm text-[#dce2ef]">{t('Facebook: รอใส่ลิงก์', 'Facebook: Pending')}</p>
          <p className="mt-1.5 text-sm text-[#dce2ef]">{t('LINE: รอใส่ไอดี', 'LINE: Pending')}</p>
          <p className="mt-1.5 text-sm text-[#dce2ef]">{t('โทรศัพท์: รอใส่เบอร์ติดต่อ', 'Phone: Pending')}</p>
        </div>
        <div>
          <div className="flex size-[102px] flex-col items-center justify-center rounded-[16px] border border-white/15 bg-white/10 text-center text-xs text-white/80">
            <Icon name="photo" size={20} />
            <span className="mt-1">QR Code</span>
          </div>
          <p className="mt-2 text-sm">{t('พื้นที่ QR Code', 'QR Code slot')}</p>
        </div>
      </div>
      <div
        className={`${WRAP_CLASS} relative flex flex-wrap items-center justify-between gap-x-4 border-t border-white/10 py-3 text-sm text-[#dce2ef]`}
      >
        <span>© 2027 Rajabhat Expo · NRRU</span>
        <a
          href={routeLink('design-system')}
          className="inline-flex min-h-11 items-center underline decoration-white/40 underline-offset-4 transition-colors hover:text-gold"
        >
          Design System
        </a>
      </div>
    </footer>
  )
}

export default Footer

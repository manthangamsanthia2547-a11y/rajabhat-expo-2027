export const MEDIA = {
  heroBanner: '/media/banners/hero-banner.jpg',
  logoNrru: '/media/brand/logo_nrru.webp',
} as const

export const SITE = {
  titleTH: 'ราชภัฏเพื่อแผ่นดิน · Rajabhat Expo 2027',
  titleEN: 'Rajabhat Expo 2027',
  dateTH: '13–16 กุมภาพันธ์ 2570',
  dateEN: '13–16 February 2027',
} as const

export const NAV_ITEMS = [
  ['', 'หน้าแรก', 'Home'],
  ['schedule', 'กำหนดการ', 'Schedule'],
  ['exhibition', 'นิทรรศการ', 'Exhibition'],
  ['conference', 'ประชุมเสวนา', 'Conference'],
  ['speakers', 'วิทยากร', 'Speakers'],
  ['documents', 'เอกสาร', 'Documents'],
  ['certificates', 'ใบประกาศนียบัตร', 'Certificates'],
  ['news', 'ข่าวสาร', 'News'],
  ['about', 'เกี่ยวกับงาน', 'About'],
  ['login', 'เข้าสู่ระบบ', 'Login'],
  ['register', 'ลงทะเบียน', 'Register'],
  ['statistics', 'สถิติผู้เข้าร่วมงาน', 'Event Statistics'],
] as const

export const WRAP_CLASS = 'mx-auto w-full max-w-[1376px] px-5 sm:px-8 lg:px-12'
export const FIELD_CLASS = 'field-soft'
export const PANEL_CLASS = 'card-soft'

export const routeLink = (p: string) => `#/${p}`
export const readRoute = () => (window.location.hash.startsWith('#/') ? window.location.hash.slice(2) : '')

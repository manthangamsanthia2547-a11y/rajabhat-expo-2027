import { useEffect, useState, type ReactNode } from 'react'
import { NAV_ITEMS, readRoute } from '@/config/site'
import { LanguageContext } from '@/context/LanguageContext'
import { Footer } from '@/components/layout/Footer'
import { Header } from '@/components/layout/Header'
import { PageLayout, SurveyBand } from '@/components/layout/PageLayout'
import { RegistrationGrid } from '@/components/sections/HomeSections'
import { AboutPage } from '@/pages/AboutPage'
import { DesignSystemPage } from '@/pages/DesignSystemPage'
import { DocumentsPage } from '@/pages/DocumentsPage'
import { EventViewsPage } from '@/pages/EventViewsPage'
import { HomePage } from '@/pages/HomePage'
import { NewsPage } from '@/pages/NewsPage'
import { ServicePage } from '@/pages/ServicePage'
import { SpeakersPage } from '@/pages/SpeakersPage'
import { StatisticsPage } from '@/pages/StatisticsPage'

export default function App() {
  const [route, setRoute] = useState(readRoute)
  const [en, setEn] = useState(() => new URLSearchParams(window.location.search).get('lang') === 'en')
  const [page, id] = route.split('/')

  useEffect(() => {
    const change = () => {
      if (window.location.hash.startsWith('#/') || !window.location.hash) setRoute(readRoute())
    }
    window.addEventListener('hashchange', change)
    return () => window.removeEventListener('hashchange', change)
  }, [])

  useEffect(() => {
    document.documentElement.lang = en ? 'en' : 'th'
    const item = NAV_ITEMS.find((x) => x[0] === page)
    document.title = `${item?.[en ? 2 : 1] || 'Design System'} | Rajabhat Expo 2027`
  }, [page, en])

  useEffect(() => {
    if (!window.location.hash || window.location.hash.startsWith('#/')) {
      window.scrollTo(0, 0)
      if (window.location.hash) document.getElementById('main')?.focus({ preventScroll: true })
    }
  }, [route])

  function changeLanguage(value: boolean) {
    setEn(value)
    const url = new URL(window.location.href)
    value ? url.searchParams.set('lang', 'en') : url.searchParams.delete('lang')
    window.history.replaceState(null, '', url)
  }

  let content: ReactNode
  switch (page) {
    case 'schedule':
    case 'conference':
    case 'exhibition':
      content = <EventViewsPage page={page} key={page} />
      break
    case 'speakers':
      content = <SpeakersPage />
      break
    case 'documents':
      content = <DocumentsPage />
      break
    case 'news':
      content = <NewsPage id={id} />
      break
    case 'certificates':
      content = <ServicePage />
      break
    case 'login':
      content = <ServicePage login key="login" />
      break
    case 'register':
      content = (
        <PageLayout
          page="register"
          description={
            en
              ? 'Registration types layout (pending official links).'
              : 'โครงร่างประเภทการลงทะเบียน (รอใส่ข้อมูลและลิงก์จริง)'
          }
        >
          <RegistrationGrid />
        </PageLayout>
      )
      break
    case 'about':
      content = <AboutPage />
      break
    case 'statistics':
      content = <StatisticsPage />
      break
    case 'design-system':
      content = <DesignSystemPage />
      break
    default:
      content = <HomePage />
  }

  return (
    <LanguageContext.Provider value={en}>
      <Header page={page} en={en} setEn={changeLanguage} />
      <main id="main" tabIndex={-1}>
        {content}
        {!page && <SurveyBand />}
      </main>
      <Footer />
    </LanguageContext.Provider>
  )
}

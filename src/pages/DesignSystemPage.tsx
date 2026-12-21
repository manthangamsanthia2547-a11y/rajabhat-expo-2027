import { PANEL_CLASS, routeLink } from '@/config/site'
import { PageLayout } from '@/components/layout/PageLayout'
import { Btn } from '@/components/ui/Button'
import { SectionHead } from '@/components/ui/Common'

const palette = [
  ['Deep Navy', '#101F46'],
  ['Royal Blue', '#193B78'],
  ['Champagne Gold', '#D8B36A'],
  ['Warm Cream', '#F8F4EC'],
  ['White', '#FFFFFF'],
  ['Light Gray', '#E9E9EC'],
]

export function DesignSystemPage() {
  return (
    <PageLayout page="design-system" description="Soft Rounded Premium UI tokens and reusable components.">
      <SectionHead title="Foundation" kicker="Tokens" />
      <div className="grid grid-cols-2 gap-4 sm:grid-cols-3">
        {palette.map(([label, color]) => (
          <div key={label} className={`${PANEL_CLASS} overflow-hidden`}>
            <div className="h-20" style={{ background: color }} />
            <div className="p-3 text-sm font-bold">
              {label} <span className="text-muted">{color}</span>
            </div>
          </div>
        ))}
      </div>
      <div className="mt-8">
        <SectionHead title="Components" kicker="UI library" />
        <div className="flex flex-wrap gap-3">
          <Btn href={routeLink('register')}>Primary Gold</Btn>
          <Btn href={routeLink('documents')} variant="outline">
            Secondary Outline
          </Btn>
          <Btn href={routeLink('schedule')} variant="dark">
            Navy Dark
          </Btn>
          <Btn href={routeLink('register')} pill>
            Pill Primary
          </Btn>
        </div>
      </div>
    </PageLayout>
  )
}

export default DesignSystemPage

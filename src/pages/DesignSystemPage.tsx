import { PANEL_CLASS, routeLink } from '@/config/site'
import { PageLayout } from '@/components/layout/PageLayout'
import { Btn } from '@/components/ui/Button'
import { SectionHead } from '@/components/ui/Common'

const palette = [
  ['Plum', '#2A1430'],
  ['Grape', '#4A2650'],
  ['Orchid', '#704B83'],
  ['Mauve', '#9870A8'],
  ['Lilac', '#C9A5EE'],
  ['Cream', '#F2F0E4'],
  ['Ivory', '#F0F0E3'],
  ['Sun', '#F1C732'],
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
          <Btn href={routeLink('register')}>Primary Purple</Btn>
          <Btn href={routeLink('documents')} variant="outline">
            Secondary Outline
          </Btn>
          <Btn href={routeLink('schedule')} variant="dark">
            Plum Dark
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

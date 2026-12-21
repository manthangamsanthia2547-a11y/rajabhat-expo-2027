import type { ReactNode } from 'react'
import { Icon } from './Icons'

export type ButtonVariant = 'gold' | 'light' | 'outline' | 'dark' | 'white'
export type ButtonSize = 'sm' | 'md' | 'lg'

export function Btn({
  href,
  children,
  variant = 'gold',
  icon = 'arrow',
  size = 'md',
  pill = false,
}: {
  href: string
  children: ReactNode
  variant?: ButtonVariant
  icon?: string
  size?: ButtonSize
  pill?: boolean
}) {
  const radius = pill
    ? 'rounded-full'
    : variant === 'gold'
      ? size === 'lg'
        ? 'rounded-[22px]'
        : 'rounded-[20px]'
      : size === 'lg'
        ? 'rounded-[20px]'
        : 'rounded-[18px]'

  const sizing = {
    sm: 'min-h-[42px] px-5 py-2 text-sm',
    md: 'min-h-[46px] px-6 py-2.5 text-sm',
    lg: 'min-h-[54px] px-8 py-3.5 text-[15px]',
  }[size]

  const style = {
    gold: 'btn-primary',
    light: 'btn-light',
    outline: 'btn-outline',
    dark: 'btn-dark',
    white: 'btn-white',
  }[variant]

  return (
    <a href={href} className={`btn-soft ${radius} ${sizing} ${style}`}>
      {children}
      {icon && <Icon name={icon} size={size === 'lg' ? 18 : 17} />}
    </a>
  )
}

export default Btn

import { createContext, useContext } from 'react'

export const LanguageContext = createContext(false)

export function useLang() {
  return useContext(LanguageContext)
}

export function useT() {
  const en = useContext(LanguageContext)
  return (th: string, eng: string) => (en ? eng : th)
}

import type { ReactNode } from 'react'
import { Tune } from '../atoms/Tune'
import styles from './LoginLayout.module.css'

export function LoginLayout({ children }: { children: ReactNode }) {
  return (
    <main className={styles.page}>
      <div className={styles.text}>{children}</div>
      <div className={styles.tune}>
        <Tune name="Ostify" steps={40} />
      </div>
    </main>
  )
}

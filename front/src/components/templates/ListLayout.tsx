import type { ReactNode } from 'react'
import styles from './ListLayout.module.css'

type Props = {
  title: string
  lead: string
  /** What the player can do with the whole list */
  action?: ReactNode
  footer?: ReactNode
  children: ReactNode
}

export function ListLayout({ title, lead, action, footer, children }: Props) {
  return (
    <section>
      <div className={styles.intro}>
        <h1>{title}</h1>
        <p className={styles.lead}>{lead}</p>
        {action}
      </div>
      {children}
      {footer && <div className={styles.footer}>{footer}</div>}
    </section>
  )
}

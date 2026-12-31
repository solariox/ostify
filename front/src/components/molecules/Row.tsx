import type { ComponentProps, ReactNode } from 'react'
import { Cover } from '../atoms/Cover'
import styles from './Row.module.css'

type Props = {
  title: string
  cover: ComponentProps<typeof Cover>
  children: ReactNode
}

export function Row({ title, cover, children }: Props) {
  return (
    <article className={styles.row}>
      <div>
        <Cover {...cover} />
      </div>
      <div className={styles.body}>
        <h2>{title}</h2>
        {children}
      </div>
    </article>
  )
}

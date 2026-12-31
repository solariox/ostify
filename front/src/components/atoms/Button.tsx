import type { ComponentProps } from 'react'
import styles from './Button.module.css'

type Props = Omit<ComponentProps<'button'>, 'className' | 'type'> & {
  /** `add` and `quietAdd` are kept for what puts music in the library */
  variant?: 'add' | 'quiet' | 'quietAdd'
}

export function Button({ variant, ...props }: Props) {
  return <button type="button" className={buttonClass(variant)} {...props} />
}

type LinkProps = {
  href: string
  children: string
}

/** Looks like a button, but leads to a page served by Symfony. */
export function ButtonLink({ href, children }: LinkProps) {
  return (
    <a className={buttonClass()} href={href}>
      {children}
    </a>
  )
}

function buttonClass(variant?: Props['variant']) {
  return variant ? `${styles.button} ${styles[variant]}` : styles.button
}

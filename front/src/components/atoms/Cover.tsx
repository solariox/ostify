import { useId, type SyntheticEvent } from 'react'
import styles from './Cover.module.css'

type Props = {
  src: string | null
  /** In color when owned, else in the four shades of a Game Boy, and damaged when missing */
  state: 'owned' | 'shades' | 'missing'
}

/** A decorative picture. Stays plain when there is none at this address. */
export function Cover({ src, state }: Props) {
  const id = useId()

  if (!src) {
    return <div className={styles.cover} />
  }

  const shades = { filter: `url(#${id})` }

  return (
    <div className={state === 'owned' ? `${styles.cover} ${styles.owned}` : styles.cover}>
      <ShadesFilter id={id} />
      <img className={styles.picture} style={shades} src={src} alt="" loading="lazy" onError={hide} />
      {state === 'missing' && (
        <img className={styles.torn} style={shades} src={src} alt="" loading="lazy" onError={hide} />
      )}
      <img className={styles.color} src={src} alt="" loading="lazy" onError={hide} />
    </div>
  )
}

/** Turns a picture gray, then replaces the grays with four greens, from the darkest to the lightest. */
function ShadesFilter({ id }: { id: string }) {
  return (
    <svg width="0" height="0" style={{ position: 'absolute' }} aria-hidden="true">
      <filter id={id} colorInterpolationFilters="sRGB">
        <feColorMatrix type="saturate" values="0" />
        <feComponentTransfer>
          <feFuncR type="discrete" tableValues="0.106 0.271 0.561 0.824" />
          <feFuncG type="discrete" tableValues="0.165 0.341 0.639 0.859" />
          <feFuncB type="discrete" tableValues="0.114 0.227 0.384 0.682" />
        </feComponentTransfer>
      </filter>
    </svg>
  )
}

function hide(event: SyntheticEvent<HTMLImageElement>) {
  event.currentTarget.style.visibility = 'hidden'
}

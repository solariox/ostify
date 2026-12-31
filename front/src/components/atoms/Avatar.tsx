import styles from './Avatar.module.css'

export function Avatar({ src }: { src: string }) {
  return <img className={styles.avatar} src={src} alt="" width="32" height="32" />
}

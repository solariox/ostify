import styles from './Alert.module.css'

export function Alert({ children }: { children: string }) {
  return (
    <p role="alert" className={styles.alert}>
      {children}
    </p>
  )
}

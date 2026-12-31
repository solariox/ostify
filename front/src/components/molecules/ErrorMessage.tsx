import { Alert } from '../atoms/Alert'
import { Button } from '../atoms/Button'
import styles from './ErrorMessage.module.css'

type Props = {
  children: string
  onRetry: () => unknown
}

export function ErrorMessage({ children, onRetry }: Props) {
  return (
    <div className={styles.message}>
      <Alert>{children}</Alert>
      <Button onClick={() => void onRetry()}>Try again</Button>
    </div>
  )
}

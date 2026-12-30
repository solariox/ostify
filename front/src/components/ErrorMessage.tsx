import type { ReactNode } from 'react'

type Props = {
  children: ReactNode
  onRetry: () => void
}

export function ErrorMessage({ children, onRetry }: Props) {
  return (
    <div role="alert" className="error">
      <p>{children}</p>
      <button type="button" onClick={() => onRetry()}>
        Try again
      </button>
    </div>
  )
}

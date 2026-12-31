type Props = {
  href: string
  /** What screen readers say, when the text alone is not clear enough */
  label: string
  children: string
}

export function ExternalLink({ href, label, children }: Props) {
  return (
    <a href={href} target="_blank" rel="noreferrer" aria-label={label}>
      {children}
    </a>
  )
}

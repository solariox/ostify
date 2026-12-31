export function Loading({ children }: { children: string }) {
  return <p aria-busy="true">{children}</p>
}

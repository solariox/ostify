import { NavLink } from 'react-router'
import styles from './Navigation.module.css'

export function Navigation() {
  return (
    <nav className={styles.navigation}>
      <NavLink to="/" className={linkClass}>
        My games
      </NavLink>
      <NavLink to="/discover" className={linkClass}>
        Games to discover
      </NavLink>
    </nav>
  )
}

function linkClass({ isActive }: { isActive: boolean }) {
  return isActive ? `${styles.link} ${styles.active}` : styles.link
}

import { melody } from '../../melody'
import styles from './Tune.module.css'

const CELL = 10
const PITCHES = 7

type Props = {
  /** The notes come from this name */
  name: string
  steps: number
}

/** A decorative tune, drawn as the grid of a music tracker. */
export function Tune({ name, steps }: Props) {
  return (
    <svg className={styles.tune} viewBox={`0 0 ${steps * CELL} ${PITCHES * CELL}`} aria-hidden="true">
      <g className={styles.grid}>
        {Array.from({ length: steps * PITCHES }, (_, index) => (
          <rect
            key={index}
            x={(index % steps) * CELL + 4}
            y={Math.floor(index / steps) * CELL + 4}
            width="2"
            height="2"
          />
        ))}
      </g>
      <g className={styles.notes}>
        {melody(name, steps, PITCHES).map(({ step, pitch, length }) => (
          <rect key={step} x={step * CELL + 0.5} y={pitch * CELL + 0.5} width={length * CELL - 1} height={CELL - 1} />
        ))}
      </g>
    </svg>
  )
}

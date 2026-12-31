import { describe, expect, it } from 'vitest'
import { melody } from './melody'

describe('melody', () => {
  it('always gives the same notes for the same game', () => {
    expect(melody('Celeste', 32, 7)).toEqual(melody('Celeste', 32, 7))
    expect(melody('Celeste', 32, 7)).not.toEqual(melody('Hades', 32, 7))
  })

  it.each(['Celeste', 'Hades', 'Pokémon', '东方', ''])('stays on the grid for "%s"', (name) => {
    const notes = melody(name, 32, 7)

    expect(notes[0]?.step).toBe(0)
    expect(notes.every(({ pitch }) => pitch >= 0 && pitch < 7)).toBe(true)
    expect(notes.every(({ step, length }) => step + length <= 32)).toBe(true)
  })
})

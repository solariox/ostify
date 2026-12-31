export type Note = {
  step: number
  /** 0 is the highest */
  pitch: number
  length: number
}

/** Writes a tune from a text: the same text always gives the same notes. */
export function melody(text: string, steps: number, pitches: number): Note[] {
  const random = randomFrom(text)
  const notes: Note[] = []
  let pitch = Math.floor(random() * pitches)

  for (let step = 0; step < steps;) {
    const length = Math.min(1 + Math.floor(random() * 3), steps - step)
    // One silence in five, but never at the start
    if (step === 0 || random() > 0.2) {
      notes.push({ step, pitch, length })
    }
    step += length
    // Moves by a few notes, and bounces on the edges
    const next = pitch + Math.floor(random() * 5) - 2
    pitch = next < 0 || next >= pitches ? pitches - 1 - pitch : next
  }

  return notes
}

/** Random numbers between 0 and 1, always the same for a given text (FNV-1a, then mulberry32). */
function randomFrom(text: string) {
  let state = 2166136261
  for (const character of text) {
    state = Math.imul(state ^ character.codePointAt(0)!, 16777619)
  }

  return () => {
    state = (state + 0x6d2b79f5) | 0
    let value = Math.imul(state ^ (state >>> 15), 1 | state)
    value = (value + Math.imul(value ^ (value >>> 7), 61 | value)) ^ value

    return ((value ^ (value >>> 14)) >>> 0) / 2 ** 32
  }
}

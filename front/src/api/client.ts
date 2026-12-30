export class ApiError extends Error {
  readonly status: number

  constructor(status: number) {
    super(`The API answered ${status}`)
    this.status = status
  }
}

/** Same origin as the app, so the browser sends the session cookie by itself. */
async function request(url: string, init: RequestInit): Promise<Response> {
  const response = await fetch(url, init)
  if (!response.ok) {
    throw new ApiError(response.status)
  }

  return response
}

export async function getJson<T>(url: string, signal?: AbortSignal): Promise<T> {
  const response = await request(url, { headers: { Accept: 'application/json' }, signal })

  return response.json()
}

export async function send(method: 'POST' | 'DELETE', url: string, body?: unknown): Promise<void> {
  await request(url, {
    method,
    headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
    body: body === undefined ? undefined : JSON.stringify(body),
  })
}

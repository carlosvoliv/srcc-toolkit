// Thin client over the demo PHP backend (see server/index.php).
const BASE = '/api'

async function asJson(res) {
  const data = await res.json().catch(() => ({}))
  if (!res.ok) throw new Error(data.error || `HTTP ${res.status}`)
  return data
}

export async function health() {
  return asJson(await fetch(`${BASE}/health`))
}

export async function listLotes({ bucket = null, search = '', page = 1 } = {}) {
  const params = new URLSearchParams({ page: String(page) })
  if (bucket) params.set('bucket', bucket)
  if (search) params.set('search', search)
  return asJson(await fetch(`${BASE}/lotes?${params}`))
}

export async function getLote(id) {
  return asJson(await fetch(`${BASE}/lotes/${id}`))
}

export async function importCsv(file) {
  const fd = new FormData()
  fd.append('arquivo', file)
  return asJson(await fetch(`${BASE}/lotes/csv`, { method: 'POST', body: fd }))
}

export async function importManual(operacoes) {
  return asJson(await fetch(`${BASE}/lotes/manual`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ operacoes }),
  }))
}

export async function importBackoffice() {
  return asJson(await fetch(`${BASE}/lotes/backoffice`, { method: 'POST' }))
}

export async function corrigirRegistro(id, dados) {
  return asJson(await fetch(`${BASE}/registros/${id}`, {
    method: 'PATCH',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ dados }),
  }))
}

export async function enviarLote(id) {
  return asJson(await fetch(`${BASE}/lotes/${id}/enviar`, { method: 'POST' }))
}

export const sampleUrl = `${BASE}/sample`

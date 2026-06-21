// LGPD-on-the-UI: mask the CPF, keeping only the last id digit + check digits.
export function maskCpf(value) {
  if (!value) return ''
  const d = String(value).replace(/\D/g, '')
  if (d.length !== 11) return value
  return `***.***.**${d[8]}-${d.slice(9)}`
}

// Lote triage bucket -> situação chip.
const LOTE = {
  precisa_acao: { label: 'Precisa de ação', variant: 'err' },
  validado: { label: 'Validado', variant: 'blue' },
  processado: { label: 'Processado', variant: 'ok' },
  vazio: { label: 'Vazio', variant: 'grey' },
}
export function loteMeta(bucket) {
  return LOTE[bucket] || { label: bucket, variant: 'grey' }
}

// Per-record status -> chip.
const REGISTRO = {
  invalido: { label: 'Inválido', variant: 'err' },
  valido: { label: 'Válido', variant: 'ok' },
  aceito: { label: 'Aceito', variant: 'ok' },
  recusado: { label: 'Recusado', variant: 'err' },
}
export function registroMeta(status) {
  return REGISTRO[status] || { label: status, variant: 'grey' }
}

const ORIGEM = {
  csv: { label: 'CSV', icon: 'file' },
  manual: { label: 'Manual', icon: 'edit' },
  backoffice: { label: 'Backoffice', icon: 'layers' },
}
export function origemMeta(origem) {
  return ORIGEM[origem] || { label: origem, icon: 'file' }
}

export function relativeTime(iso) {
  if (!iso) return '—'
  const diff = Math.round((Date.now() - new Date(iso).getTime()) / 1000)
  if (diff < 60) return 'agora há pouco'
  if (diff < 3600) return `há ${Math.floor(diff / 60)} min`
  if (diff < 86400) return `há ${Math.floor(diff / 3600)} h`
  return `há ${Math.floor(diff / 86400)} d`
}

export function absoluteTime(iso) {
  return iso ? new Date(iso).toLocaleString('pt-BR') : ''
}

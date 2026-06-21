<script setup>
import { ref, computed, watch } from 'vue'
import { FacetDrawer, FacetChip, FacetStepper, FacetSpinner, FacetIcon, FacetButton, FacetIconButton } from 'facet-ui'
import { getLote, enviarLote } from '../api'
import { loteMeta, registroMeta, origemMeta, maskCpf, relativeTime } from '../lib/format'
import CorrigirModal from './CorrigirModal.vue'

const props = defineProps({
  modelValue: { type: Boolean, default: false },
  loteId: { type: Number, default: null },
})
const emit = defineEmits(['update:modelValue', 'changed', 'notify'])

const lote = ref(null)
const loading = ref(false)
const enviando = ref(false)
const corrigindo = ref(null)
const modalAberto = ref(false)

async function carregar() {
  if (!props.loteId) return
  loading.value = true
  try {
    lote.value = await getLote(props.loteId)
  } finally {
    loading.value = false
  }
}

watch(() => [props.modelValue, props.loteId], ([open]) => {
  if (open && props.loteId) carregar()
})

const meta = computed(() => loteMeta(lote.value?.bucket))
const podeEnviar = computed(() => lote.value && lote.value.valido > 0 && lote.value.invalido === 0)

const steps = computed(() => {
  if (!lote.value) return []
  const enviados = lote.value.aceito + lote.value.recusado
  return [
    { label: 'Importado', state: 'done' },
    { label: 'Validado', state: lote.value.invalido > 0 ? 'error' : 'done' },
    { label: 'Enviado', state: enviados > 0 ? 'done' : 'idle' },
  ]
})

const EVENTO = { 1: 'Portabilidade', 2: 'Liquidação antecipada', 3: 'Refinanciamento' }

function corrigir(registro) {
  corrigindo.value = registro
  modalAberto.value = true
}

async function aoSalvar() {
  await carregar()
  emit('changed')
}

async function enviar() {
  enviando.value = true
  try {
    const r = await enviarLote(props.loteId)
    lote.value = r.lote
    emit('changed')
    emit('notify', `Enviado como ${r.nome_arquivo} — ${lote.value.aceito} aceitos, ${lote.value.recusado} recusados.`)
  } catch (e) {
    emit('notify', e.message)
  } finally {
    enviando.value = false
  }
}

function close() {
  emit('update:modelValue', false)
}
</script>

<template>
  <FacetDrawer
    :model-value="modelValue"
    :title="lote ? lote.ref : 'Lote'"
    :subtitle="lote ? `${origemMeta(lote.origem).label} · ${relativeTime(lote.created_at)}` : ''"
    width="720px"
    @update:model-value="(v) => !v && close()"
  >
    <template #header-actions>
      <FacetIconButton name="refresh" title="Atualizar" @click="carregar" />
    </template>

    <template v-if="lote" #header-extra>
      <div class="head-extra">
        <FacetChip :variant="meta.variant">{{ meta.label }}</FacetChip>
        <div class="metrics">
          <span><b>{{ lote.total }}</b> registros</span>
          <span v-if="lote.invalido"><b>{{ lote.invalido }}</b> inválidos</span>
          <span v-if="lote.valido"><b>{{ lote.valido }}</b> válidos</span>
          <span v-if="lote.aceito"><b>{{ lote.aceito }}</b> aceitos</span>
          <span v-if="lote.recusado"><b>{{ lote.recusado }}</b> recusados</span>
        </div>
      </div>
    </template>

    <div v-if="loading" class="loading"><FacetSpinner :size="24" /></div>

    <div v-else-if="lote" class="detail">
      <div class="stepper"><FacetStepper :steps="steps" /></div>

      <div class="rows">
        <div v-for="r in lote.registros" :key="r.id" class="row" :class="{ 'row--err': registroMeta(r.status).variant === 'err' }">
          <span class="row__badge" :class="`row__badge--${registroMeta(r.status).variant}`">
            <FacetIcon :name="registroMeta(r.status).variant === 'ok' ? 'check' : 'x'" :size="13" />
          </span>
          <div class="row__body">
            <code class="row__name">{{ r.dados.numContrato || '—' }}</code>
            <span class="row__meta">
              CPF {{ maskCpf(r.dados.numCpf) }} · {{ EVENTO[r.dados.tpEvento] || 'evento ?' }}
              <template v-if="r.status === 'invalido'"> · <span class="err">{{ r.violacoes.map(v => v.codigo).join(', ') }}</span></template>
              <template v-else-if="r.status === 'recusado'"> · <span class="err">{{ r.cod_erro }}</span></template>
            </span>
          </div>
          <FacetChip :variant="registroMeta(r.status).variant" size="sm">{{ registroMeta(r.status).label }}</FacetChip>
          <div class="row__actions">
            <FacetButton v-if="r.status === 'invalido' || r.status === 'recusado'" variant="ghost" @click="corrigir(r)">Corrigir</FacetButton>
          </div>
        </div>
      </div>
    </div>

    <template #footer>
      <div class="footer">
        <FacetButton variant="ghost" @click="close">Fechar</FacetButton>
        <FacetButton variant="primary" :disabled="!podeEnviar" :loading="enviando" @click="enviar">
          <FacetIcon name="commit" :size="14" /> Enviar à Núclea<template v-if="lote && lote.valido"> · {{ lote.valido }}</template>
        </FacetButton>
      </div>
    </template>
  </FacetDrawer>

  <CorrigirModal v-model="modalAberto" :registro="corrigindo" @saved="aoSalvar" />
</template>

<style scoped>
.head-extra { display: flex; flex-direction: column; gap: 10px; }
.metrics { display: flex; flex-wrap: wrap; gap: 14px; font-size: 12.5px; color: rgba(255,255,255,0.85); }
.metrics b { font-weight: 800; color: #fff; }

.loading { display: grid; place-items: center; padding: 48px; }
.detail { display: flex; flex-direction: column; gap: 18px; }
.stepper { padding: 14px 16px; border-radius: var(--ft-radius); background: var(--ft-header-grad); }

.rows { display: flex; flex-direction: column; gap: 8px; }
.row { display: flex; align-items: center; gap: 11px; padding: 10px 12px; border-radius: var(--ft-radius-sm); border: 1px solid var(--ft-border); background: var(--ft-surface-base); }
.row--err { border-color: var(--ft-chip-err-line); }
.row__badge { flex: 0 0 26px; width: 26px; height: 26px; border-radius: 50%; display: grid; place-items: center; }
.row__badge--ok { background: var(--ft-chip-ok-bg); color: var(--ft-chip-ok-fg); }
.row__badge--err { background: var(--ft-chip-err-bg); color: var(--ft-chip-err-fg); }
.row__badge--grey { background: var(--ft-neutral-bg); color: var(--ft-text-soft); }
.row__body { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 2px; }
.row__name { font-family: var(--ft-font-mono); font-size: 12.5px; font-weight: 600; }
.row__meta { font-size: 11.5px; color: var(--ft-text-soft); }
.row__meta .err { color: var(--ft-chip-err-fg); font-weight: 600; }
.row__actions { display: flex; align-items: center; }

.footer { display: flex; gap: 10px; justify-content: flex-end; width: 100%; }
</style>

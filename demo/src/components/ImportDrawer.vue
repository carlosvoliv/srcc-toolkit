<script setup>
import { ref } from 'vue'
import { FacetDrawer, FacetButton, FacetAlert, FacetIcon, FacetChip } from 'facet-ui'
import OperacaoForm from './OperacaoForm.vue'
import { importCsv, importManual, importBackoffice, sampleUrl } from '../api'

const emit = defineEmits(['update:modelValue', 'success', 'notify'])
defineProps({ modelValue: { type: Boolean, default: false } })

const aba = ref('csv')
const erro = ref('')
const ocupado = ref(false)

// CSV
const inputEl = ref(null)
const dragging = ref(false)

// Manual
const nova = ref({})
const operacoes = ref([])

function close() {
  emit('update:modelValue', false)
  setTimeout(() => {
    aba.value = 'csv'
    erro.value = ''
    operacoes.value = []
    nova.value = {}
  }, 200)
}

async function comResultado(promessa) {
  ocupado.value = true
  erro.value = ''
  try {
    emit('success', await promessa)
    close()
  } catch (e) {
    erro.value = e.message
  } finally {
    ocupado.value = false
  }
}

function onDrop(e) {
  dragging.value = false
  const f = e.dataTransfer?.files?.[0]
  if (f) comResultado(importCsv(f))
}
function onPick(e) {
  const f = e.target.files?.[0]
  if (f) comResultado(importCsv(f))
  e.target.value = ''
}

function adicionar() {
  operacoes.value = [...operacoes.value, nova.value]
  nova.value = {}
}
</script>

<template>
  <FacetDrawer
    :model-value="modelValue"
    title="Novo lote"
    subtitle="Envie operações ARCC001 por CSV, manualmente ou do backoffice"
    width="700px"
    @update:model-value="(v) => !v && close()"
  >
    <div class="import">
      <div class="tabs">
        <button :class="{ on: aba === 'csv' }" @click="aba = 'csv'"><FacetIcon name="file" :size="14" /> CSV</button>
        <button :class="{ on: aba === 'manual' }" @click="aba = 'manual'"><FacetIcon name="edit" :size="14" /> Manual</button>
        <button :class="{ on: aba === 'backoffice' }" @click="aba = 'backoffice'"><FacetIcon name="layers" :size="14" /> Backoffice</button>
      </div>

      <FacetAlert v-if="erro" variant="error">{{ erro }}</FacetAlert>

      <!-- CSV -->
      <div v-if="aba === 'csv'" class="pane">
        <a class="ghost-link" :href="sampleUrl"><FacetIcon name="download" :size="15" /> Baixar CSV de exemplo</a>
        <div
          class="dz" :class="{ 'dz--hot': dragging }"
          role="button" tabindex="0"
          @click="inputEl.click()" @keydown.enter.space.prevent="inputEl.click()"
          @dragover.prevent="dragging = true" @dragleave.prevent="dragging = false" @drop.prevent="onDrop"
        >
          <input ref="inputEl" type="file" accept=".csv,text/csv,text/plain" class="hidden" @change="onPick" />
          <div class="dz__ic"><FacetIcon name="file" :size="24" /></div>
          <strong>Arraste o CSV aqui</strong>
          <span class="dz__hint">ou clique para selecionar — cabeçalho + uma linha por operação</span>
        </div>
      </div>

      <!-- Manual -->
      <div v-else-if="aba === 'manual'" class="pane">
        <OperacaoForm v-model="nova" />
        <div class="manual-actions">
          <FacetChip variant="grey" size="sm">{{ operacoes.length }} na fila</FacetChip>
          <FacetButton variant="ghost" @click="adicionar">Adicionar à fila</FacetButton>
          <FacetButton variant="primary" :disabled="!operacoes.length" :loading="ocupado" @click="comResultado(importManual(operacoes))">
            Criar lote · {{ operacoes.length }}
          </FacetButton>
        </div>
      </div>

      <!-- Backoffice -->
      <div v-else class="pane">
        <p class="bko">Puxa os contratos já aprovados no backoffice (fonte de banco) como um lote, sem digitação. Eles passam pela mesma validação ERCC.</p>
        <FacetButton variant="primary" :loading="ocupado" @click="comResultado(importBackoffice())">
          <FacetIcon name="layers" :size="14" /> Puxar contratos aprovados
        </FacetButton>
      </div>
    </div>

    <template #footer>
      <div class="footer"><FacetButton variant="ghost" @click="close">Fechar</FacetButton></div>
    </template>
  </FacetDrawer>
</template>

<style scoped>
.import { display: flex; flex-direction: column; gap: 16px; }
.hidden { display: none; }
.tabs { display: flex; gap: 6px; }
.tabs button {
  display: inline-flex; align-items: center; gap: 6px;
  padding: 8px 14px; border-radius: var(--ft-radius-sm);
  border: 1px solid var(--ft-border); background: var(--ft-surface-base);
  color: var(--ft-text-soft); font-weight: 600; font-size: 13px; cursor: pointer;
}
.tabs button.on { border-color: var(--ft-brand); color: var(--ft-brand); background: var(--ft-neutral-bg); }
.pane { display: flex; flex-direction: column; gap: 14px; }

.ghost-link { display: inline-flex; align-items: center; gap: 7px; align-self: flex-start; font-size: 13px; font-weight: 500; color: var(--ft-text-soft); text-decoration: none; padding: 6px 10px; border-radius: var(--ft-radius-sm); }
.ghost-link:hover { color: var(--ft-brand); background: var(--ft-neutral-bg); }

.dz {
  display: flex; flex-direction: column; align-items: center; gap: 6px; text-align: center;
  padding: 40px 20px; border: 1.5px dashed var(--ft-border); border-radius: var(--ft-radius);
  background: var(--ft-surface-base); cursor: pointer; transition: border-color 0.16s ease, background 0.16s ease;
}
.dz:hover, .dz--hot { border-color: var(--ft-brand); background: var(--ft-neutral-bg); }
.dz strong { font-size: 14px; color: var(--ft-text); }
.dz__hint { font-size: 12.5px; color: var(--ft-text-soft); }
.dz__ic { width: 48px; height: 48px; border-radius: var(--ft-radius-sm); display: grid; place-items: center; margin-bottom: 6px; background: var(--ft-neutral-bg); color: var(--ft-brand-strong); }

.manual-actions { display: flex; align-items: center; gap: 10px; justify-content: flex-end; }
.bko { color: var(--ft-text-soft); font-size: 13.5px; margin: 0; }
.footer { display: flex; justify-content: flex-end; width: 100%; }
</style>

<script setup>
import { ref, computed, onMounted, watch } from 'vue'
import { FacetButton, FacetIconButton, FacetInput, FacetSelect, FacetTable, FacetChip, FacetIcon } from 'facet-ui'
import themeManifest from 'facet-ui/themes.json'
import KpiHeader from './components/KpiHeader.vue'
import ImportDrawer from './components/ImportDrawer.vue'
import DetailsDrawer from './components/DetailsDrawer.vue'
import { listLotes } from './api'
import { loteMeta, origemMeta, relativeTime, absoluteTime } from './lib/format'

const THEMES = [
  { value: 'facet-dark', label: 'Facet Dark' },
  { value: '', label: 'Facet Light' },
  ...themeManifest.map((t) => ({ value: t.name, label: t.label })),
]
const theme = ref('facet-dark')
function applyTheme(value) {
  theme.value = value
  if (value) document.documentElement.dataset.theme = value
  else delete document.documentElement.dataset.theme
}

const lotes = ref([])
const summary = ref({ total: 0, precisa_acao: 0, validado: 0, processado: 0 })
const bucket = ref(null)
const search = ref('')
const searchOpen = ref(false)
const loading = ref(false)

const importOpen = ref(false)
const detailsOpen = ref(false)
const detailLoteId = ref(null)
const toast = ref(null)

const hasFilters = computed(() => bucket.value !== null || search.value.trim() !== '')

const columns = [
  { key: 'lote', label: 'Lote' },
  { key: 'origem', label: 'Origem' },
  { key: 'situacao', label: 'Situação' },
  { key: 'desfecho', label: 'Desfecho' },
  { key: 'criado', label: 'Criado' },
  { key: 'actions', label: '', align: 'right' },
]

async function load() {
  loading.value = true
  try {
    const data = await listLotes({ bucket: bucket.value, search: search.value.trim() })
    lotes.value = data.data
    summary.value = data.summary
  } finally {
    loading.value = false
  }
}

let searchTimer = null
watch(search, () => {
  clearTimeout(searchTimer)
  searchTimer = setTimeout(load, 350)
})
watch(bucket, load)

function notify(text) {
  toast.value = text
  setTimeout(() => (toast.value = null), 4500)
}

function openDetails(id) {
  detailLoteId.value = id
  detailsOpen.value = true
}

function onImported(lote) {
  notify(`Lote ${lote.ref} importado — ${lote.invalido} a corrigir, ${lote.valido} válidos.`)
  load()
  openDetails(lote.id)
}

function clearFilters() {
  bucket.value = null
  search.value = ''
  searchOpen.value = false
}
function recolherBusca() {
  if (!search.value.trim()) searchOpen.value = false
}

onMounted(() => {
  applyTheme(theme.value)
  load()
})
</script>

<template>
  <div class="shell">
    <aside class="rail">
      <div class="rail__logo"><FacetIcon name="commit" :size="20" /></div>
    </aside>

    <main class="main">
      <header class="topbar">
        <div>
          <h1 class="title">Registro de Crédito Consignado</h1>
          <p class="subtitle">SRCC · Núclea — envio de eventos ARCC001, validação ERCC e reconciliação do retorno</p>
        </div>
        <div class="topbar__tools">
          <div class="theme-pick">
            <FacetSelect :model-value="theme" :options="THEMES" @update:model-value="applyTheme" />
          </div>
        </div>
      </header>

      <KpiHeader :summary="summary" :bucket="bucket" @update:bucket="bucket = $event" />

      <div class="toolbar">
        <div class="toolbar__left">
          <FacetButton v-if="!searchOpen" variant="ghost" @click="searchOpen = true">Buscar</FacetButton>
          <div v-else class="search">
            <FacetInput v-model="search" placeholder="Buscar por lote…" autofocus @blur="recolherBusca" />
          </div>
        </div>
        <div class="toolbar__right">
          <FacetButton variant="ghost" @click="load"><FacetIcon name="refresh" :size="14" /> Atualizar</FacetButton>
          <FacetButton variant="primary" @click="importOpen = true"><FacetIcon name="commit" :size="14" /> Novo lote</FacetButton>
        </div>
      </div>

      <div class="table-card">
        <FacetTable v-if="lotes.length" :columns="columns" :rows="lotes" clickable @row-click="openDetails($event.id)">
          <template #cell-lote="{ row }">
            <div class="c-lote">
              <span class="c-lote__ref">{{ row.ref }}</span>
              <span class="c-lote__sub">{{ row.total }} registro{{ row.total === 1 ? '' : 's' }}</span>
            </div>
          </template>
          <template #cell-origem="{ row }">
            <FacetChip variant="grey" size="sm" :icon="origemMeta(row.origem).icon">{{ origemMeta(row.origem).label }}</FacetChip>
          </template>
          <template #cell-situacao="{ row }">
            <FacetChip :variant="loteMeta(row.bucket).variant" size="sm">{{ loteMeta(row.bucket).label }}</FacetChip>
          </template>
          <template #cell-desfecho="{ row }">
            <div class="c-outcome">
              <span v-if="row.invalido" class="err">{{ row.invalido }} a corrigir</span>
              <span v-if="row.valido" class="ok">{{ row.valido }} válidos</span>
              <span v-if="row.aceito" class="ok">{{ row.aceito }} aceitos</span>
              <span v-if="row.recusado" class="err">{{ row.recusado }} recusados</span>
            </div>
          </template>
          <template #cell-criado="{ row }">
            <span class="c-time" :title="absoluteTime(row.created_at)">{{ relativeTime(row.created_at) }}</span>
          </template>
          <template #cell-actions="{ row }">
            <span class="ft-row-actions" @click.stop>
              <FacetIconButton name="eye" title="Ver detalhes" @click="openDetails(row.id)" />
            </span>
          </template>
        </FacetTable>

        <div v-else-if="!loading" class="empty">
          <template v-if="hasFilters">
            <div class="empty__ic"><FacetIcon name="list" :size="30" /></div>
            <h3>Nenhum lote para esses filtros</h3>
            <FacetButton variant="ghost" @click="clearFilters">Limpar filtros</FacetButton>
          </template>
          <template v-else>
            <div class="empty__ic"><FacetIcon name="commit" :size="30" /></div>
            <h3>Nenhum lote ainda</h3>
            <p>Envie operações por CSV, manualmente ou puxe do backoffice.</p>
            <FacetButton variant="primary" @click="importOpen = true">Criar primeiro lote</FacetButton>
          </template>
        </div>

        <div v-if="loading" class="loading-row">Carregando lotes…</div>
      </div>
    </main>

    <ImportDrawer v-model="importOpen" @success="onImported" @notify="notify" />
    <DetailsDrawer v-model="detailsOpen" :lote-id="detailLoteId" @changed="load" @notify="notify" />

    <Transition name="toast">
      <div v-if="toast" class="toast">{{ toast }}</div>
    </Transition>
  </div>
</template>

<style scoped>
.c-lote { display: flex; flex-direction: column; gap: 2px; padding: 4px 0; }
.c-lote__ref { font-family: var(--ft-font-mono); font-weight: 700; font-size: 13px; }
.c-lote__sub { font-size: 11.5px; color: var(--ft-text-soft); }
.c-outcome { display: flex; flex-direction: column; gap: 1px; font-size: 12px; }
.c-outcome .ok { color: var(--ft-chip-ok-fg); }
.c-outcome .err { color: var(--ft-chip-err-fg); font-weight: 600; }
.c-time { font-size: 12px; color: var(--ft-text-soft); }
</style>

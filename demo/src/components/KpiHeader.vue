<script setup>
import { FacetKpiCard } from 'facet-ui'

const props = defineProps({
  summary: { type: Object, required: true },
  bucket: { type: String, default: null },
})
const emit = defineEmits(['update:bucket'])

const CARDS = [
  { key: null, label: 'Total', accent: 'total', field: 'total' },
  { key: 'precisa_acao', label: 'Precisa de ação', accent: 'error', field: 'precisa_acao' },
  { key: 'validado', label: 'Validado', accent: 'volume', field: 'validado' },
  { key: 'processado', label: 'Processado', accent: 'accent', field: 'processado' },
]

function pick(card) {
  emit('update:bucket', props.bucket === card.key ? null : card.key)
}
</script>

<template>
  <div class="kpis">
    <button
      v-for="card in CARDS"
      :key="card.field"
      type="button"
      class="kpi-btn"
      :class="{ 'kpi-btn--active': bucket === card.key && card.key, 'kpi-btn--hero': card.key === 'precisa_acao' }"
      @click="pick(card)"
    >
      <FacetKpiCard
        :label="card.label"
        :value="summary[card.field] ?? 0"
        :accent="card.accent"
        :sub="bucket === card.key && card.key ? 'filtrando' : ' '"
      />
    </button>
  </div>
</template>

<style scoped>
.kpis {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(min(200px, 100%), 1fr));
  gap: 16px;
}
.kpi-btn {
  display: block; text-align: left; padding: 0; border: none; background: none;
  cursor: pointer; border-radius: var(--ft-radius);
  outline: 2px solid transparent; outline-offset: 2px;
  transition: outline-color 0.18s ease;
}
.kpi-btn--active { outline-color: var(--ft-kpi-total); }
.kpi-btn--hero.kpi-btn--active { outline-color: var(--ft-danger, #ef4444); }
.kpi-btn:focus-visible { outline-color: var(--ft-brand); }
</style>

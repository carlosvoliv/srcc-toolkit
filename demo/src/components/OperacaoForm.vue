<script setup>
import { FacetInput, FacetSelect } from 'facet-ui'

const props = defineProps({ modelValue: { type: Object, required: true } })
const emit = defineEmits(['update:modelValue'])

function set(key, val) {
  emit('update:modelValue', { ...props.modelValue, [key]: val === '' ? null : val })
}

const empregador = [{ value: '', label: '—' }, { value: '1', label: 'INSS' }, { value: '2', label: 'Público' }, { value: '3', label: 'Privado' }]
const situacao = [{ value: '', label: '—' }, { value: 'A', label: 'Ativo (inclusão/alteração)' }, { value: 'I', label: 'Inativo (remoção)' }]
const evento = [{ value: '', label: '—' }, { value: '1', label: 'Portabilidade' }, { value: '2', label: 'Liquidação antecipada' }, { value: '3', label: 'Refinanciamento' }]
const canal = [{ value: '', label: '—' }, { value: '1', label: 'Boleto' }, { value: '2', label: 'Transferência' }, { value: '3', label: 'Conta corrente' }, { value: '4', label: 'Outros' }]
const tipoLiq = [{ value: '', label: '—' }, { value: '1', label: 'Total' }]
</script>

<template>
  <div class="form-grid">
    <FacetInput label="CNPJ base (participante)" :model-value="modelValue.identdPartAdmdo ?? ''" @update:model-value="set('identdPartAdmdo', $event)" />
    <FacetInput label="CPF" :model-value="modelValue.numCpf ?? ''" @update:model-value="set('numCpf', $event)" />
    <FacetSelect label="Tipo de empregador" :options="empregador" :model-value="modelValue.tpEmpregador ?? ''" @update:model-value="set('tpEmpregador', $event)" />
    <FacetInput label="Nº do benefício (INSS)" :model-value="modelValue.numBeneficio ?? ''" @update:model-value="set('numBeneficio', $event)" />
    <FacetInput label="Matrícula" :model-value="modelValue.numMatricula ?? ''" @update:model-value="set('numMatricula', $event)" />
    <FacetInput label="Nº do contrato" :model-value="modelValue.numContrato ?? ''" @update:model-value="set('numContrato', $event)" />
    <FacetSelect label="Situação do registro" :options="situacao" :model-value="modelValue.sitRegistro ?? ''" @update:model-value="set('sitRegistro', $event)" />
    <FacetSelect label="Tipo de evento" :options="evento" :model-value="modelValue.tpEvento ?? ''" @update:model-value="set('tpEvento', $event)" />
    <FacetInput label="Data do evento" type="date" :model-value="modelValue.dtEvento ?? ''" @update:model-value="set('dtEvento', $event)" />
    <FacetInput label="Data do contrato de origem" type="date" :model-value="modelValue.dtContratoOrigem ?? ''" @update:model-value="set('dtContratoOrigem', $event)" />
    <FacetInput label="Data de liquidação" type="date" :model-value="modelValue.dtLiquidacaoContrato ?? ''" @update:model-value="set('dtLiquidacaoContrato', $event)" />
    <FacetSelect label="Canal de liquidação" :options="canal" :model-value="modelValue.canalLiquidacao ?? ''" @update:model-value="set('canalLiquidacao', $event)" />
    <FacetSelect label="Tipo de liquidação" :options="tipoLiq" :model-value="modelValue.tpLiquidacao ?? ''" @update:model-value="set('tpLiquidacao', $event)" />
  </div>
</template>

<style scoped>
.form-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
</style>

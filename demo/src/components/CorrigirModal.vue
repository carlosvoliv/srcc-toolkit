<script setup>
import { ref, watch } from 'vue'
import { FacetModal, FacetAlert } from 'facet-ui'
import OperacaoForm from './OperacaoForm.vue'
import { corrigirRegistro } from '../api'

const props = defineProps({
  modelValue: { type: Boolean, default: false },
  registro: { type: Object, default: null },
})
const emit = defineEmits(['update:modelValue', 'saved'])

const dados = ref({})
const violacoes = ref([])
const erro = ref('')
const salvando = ref(false)

watch(() => props.registro, (r) => {
  if (r) {
    dados.value = { ...r.dados }
    violacoes.value = r.violacoes ?? []
    erro.value = ''
  }
}, { immediate: true })

async function salvar() {
  salvando.value = true
  erro.value = ''
  try {
    const atualizado = await corrigirRegistro(props.registro.id, dados.value)
    violacoes.value = atualizado.violacoes ?? []
    emit('saved', atualizado)
    if (atualizado.status === 'valido') {
      emit('update:modelValue', false)
    }
  } catch (e) {
    erro.value = e.message
  } finally {
    salvando.value = false
  }
}
</script>

<template>
  <FacetModal
    :model-value="modelValue"
    title="Corrigir registro"
    confirm-text="Salvar e revalidar"
    :loading="salvando"
    max-width="660px"
    @update:model-value="emit('update:modelValue', $event)"
    @confirm="salvar"
  >
    <div class="corrigir">
      <FacetAlert v-if="violacoes.length" variant="warn" :title="`${violacoes.length} pendência(s) neste registro`">
        <ul class="ercc">
          <li v-for="(v, i) in violacoes" :key="i">
            <b>{{ v.codigo }}</b> — {{ v.mensagem }} <span class="campo">({{ v.campo }})</span>
          </li>
        </ul>
      </FacetAlert>
      <FacetAlert v-else variant="success">Registro válido — pronto para enviar.</FacetAlert>
      <FacetAlert v-if="erro" variant="error">{{ erro }}</FacetAlert>

      <OperacaoForm v-model="dados" />
    </div>
  </FacetModal>
</template>

<style scoped>
.corrigir { display: flex; flex-direction: column; gap: 14px; }
.ercc { margin: 4px 0 0; padding-left: 16px; display: flex; flex-direction: column; gap: 3px; }
.ercc .campo { color: var(--ft-text-soft); font-size: 11.5px; }
</style>

<script setup>
import { ref, watch, nextTick } from 'vue';

const props = defineProps({
    modelValue: {
        type: [String, Number, Boolean, null],
        default: '',
    },
    label: {
        type: String,
        default: '',
    },
    tipo: {
        type: String,
        default: 'text', // 'text' | 'number' | 'date' | 'email' | 'select' | 'textarea' | 'boolean'
    },
    opcoes: {
        type: Array,
        default: () => [], // ex.: [{ value: 1, label: 'Branco' }] ou ['Sim', 'Não']
    },
    placeholder: {
        type: String,
        default: '— (duplo clique para editar)',
    },
    editavel: {
        type: Boolean,
        default: false,
    },
    aGuardar: {
        type: Boolean,
        default: false,
    },
    valorFormatado: {
        type: String,
        default: '',
    },
});

const emit = defineEmits(['guardar']);

const aEditar = ref(false);
const valorDraft = ref(props.modelValue);
const inputRef = ref(null);

watch(
    () => props.modelValue,
    (novo) => {
        if (!aEditar.value) {
            valorDraft.value = novo;
        }
    }
);

function normalizarOpcao(op) {
    if (typeof op === 'object' && op !== null) {
        return { value: op.value, label: op.label };
    }
    return { value: op, label: String(op) };
}

async function iniciarEdicao() {
    if (!props.editavel || props.aGuardar) return;
    valorDraft.value = props.modelValue;
    aEditar.value = true;
    await nextTick();
    if (inputRef.value?.focus) {
        inputRef.value.focus();
    }
}

function cancelar() {
    valorDraft.value = props.modelValue;
    aEditar.value = false;
}

function confirmar() {
    if (!aEditar.value) return;

    const mudou = props.tipo === 'boolean'
        ? Boolean(valorDraft.value) !== Boolean(props.modelValue)
        : String(valorDraft.value ?? '') !== String(props.modelValue ?? '');

    aEditar.value = false;

    if (mudou) {
        emit('guardar', valorDraft.value);
    }
}

function textoExibicao() {
    if (props.valorFormatado) return props.valorFormatado;

    if (props.tipo === 'boolean') {
        return props.modelValue ? 'Sim' : 'Não';
    }

    if (props.tipo === 'select') {
        const encontrada = props.opcoes.map(normalizarOpcao).find(
            (o) => String(o.value) === String(props.modelValue)
        );
        if (encontrada) return encontrada.label;
    }

    if (props.modelValue === null || props.modelValue === undefined || String(props.modelValue).trim() === '') {
        return props.placeholder;
    }

    return String(props.modelValue);
}
</script>

<template>
    <div class="group relative">
        <!-- Modo Consulta (Duplo Clique para Editar) -->
        <div
            v-if="!aEditar"
            @dblclick="iniciarEdicao"
            :title="editavel ? 'Duplo clique para editar' : ''"
            :class="[
                'rounded-xl transition min-h-[28px] flex items-center justify-between gap-2',
                editavel
                    ? 'cursor-pointer hover:bg-amber-50/70 hover:ring-1 hover:ring-amber-300/80 px-1.5 -mx-1.5 py-0.5'
                    : 'cursor-default',
            ]"
        >
            <span
                :class="[
                    (modelValue === null || modelValue === undefined || String(modelValue).trim() === '') && !valorFormatado
                        ? 'text-gray-400 italic font-normal text-xs'
                        : '',
                ]"
                class="break-words"
            >
                {{ textoExibicao() }}
            </span>

            <span
                v-if="editavel"
                class="opacity-0 group-hover:opacity-100 text-[10px] font-bold text-amber-700 bg-amber-100/90 px-1.5 py-0.5 rounded shrink-0 transition"
            >
                ✎ 2x clique
            </span>
        </div>

        <!-- Modo Edição Inline -->
        <div v-else class="space-y-1.5 py-0.5" @click.stop>
            <select
                v-if="tipo === 'select'"
                ref="inputRef"
                v-model="valorDraft"
                @keydown.esc.prevent="cancelar"
                @keydown.enter.prevent="confirmar"
                class="w-full px-2.5 py-1.5 rounded-lg border border-obsidian bg-white text-xs font-semibold text-obsidian focus:outline-none ring-2 ring-crimson/20"
            >
                <option
                    v-for="op in opcoes.map(normalizarOpcao)"
                    :key="String(op.value)"
                    :value="op.value"
                >
                    {{ op.label }}
                </option>
            </select>

            <label
                v-else-if="tipo === 'boolean'"
                class="inline-flex items-center gap-2 px-2.5 py-1.5 rounded-lg border border-obsidian bg-white text-xs font-bold text-obsidian cursor-pointer"
            >
                <input
                    ref="inputRef"
                    type="checkbox"
                    v-model="valorDraft"
                    @keydown.esc.prevent="cancelar"
                    @keydown.enter.prevent="confirmar"
                    class="rounded border-gray-300 text-crimson"
                >
                <span>{{ label || 'Ativo' }}</span>
            </label>

            <textarea
                v-else-if="tipo === 'textarea'"
                ref="inputRef"
                v-model="valorDraft"
                rows="3"
                @keydown.esc.prevent="cancelar"
                class="w-full px-2.5 py-1.5 rounded-lg border border-obsidian bg-white text-xs text-obsidian focus:outline-none ring-2 ring-crimson/20"
            ></textarea>

            <input
                v-else
                ref="inputRef"
                :type="tipo"
                v-model="valorDraft"
                :step="tipo === 'number' ? '0.01' : undefined"
                @keydown.enter.prevent="confirmar"
                @keydown.esc.prevent="cancelar"
                class="w-full px-2.5 py-1.5 rounded-lg border border-obsidian bg-white text-xs font-semibold text-obsidian focus:outline-none ring-2 ring-crimson/20"
            >

            <div class="flex items-center justify-end gap-1.5">
                <button
                    type="button"
                    @click="cancelar"
                    class="px-2 py-1 rounded-md border border-gray-300 bg-white text-[10px] font-bold text-gray-600 hover:text-obsidian cursor-pointer"
                >
                    Cancelar (Esc)
                </button>
                <button
                    type="button"
                    @click="confirmar"
                    :disabled="aGuardar"
                    class="px-2.5 py-1 rounded-md bg-crimson hover:bg-crimson-hover text-white text-[10px] font-bold cursor-pointer"
                >
                    {{ aGuardar ? 'A guardar...' : 'Guardar' }}
                </button>
            </div>
        </div>
    </div>
</template>
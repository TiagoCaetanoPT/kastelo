<script setup>
import { ref, computed, watch, onBeforeUnmount } from 'vue';

const props = defineProps({
    modelValue: { type: [String, Number, null], default: '' },
    options: { type: Array, default: () => [] },
    label: { type: String, default: '' },
    placeholder: { type: String, default: 'Escreva para filtrar...' },
    emptyOptionText: { type: String, default: '— Selecionar —' },
    allowEmpty: { type: Boolean, default: true },
    disabled: { type: Boolean, default: false },
    getOptionValue: { type: Function, default: (opt) => opt.id },
    getOptionLabel: { type: Function, default: (opt) => opt.titulo || opt.nome || String(opt) },
    getOptionSublabel: { type: Function, default: (opt) => opt.escalao || opt.polo || '' },
    getOptionBadge: { type: Function, default: () => '' },
    getSearchText: {
        type: Function,
        default: (opt) =>
            [
                opt.titulo,
                opt.nome,
                opt.escalao,
                opt.polo,
                opt.foco,
                opt.graduacao,
                opt.nif,
                opt.telefone,
                opt.duracao_min ? `${opt.duracao_min} min` : '',
            ]
                .filter(Boolean)
                .join(' '),
    },
});

const emit = defineEmits(['update:modelValue', 'change']);

const textoPesquisa = ref('');
const aberto = ref(false);
const aFiltrar = ref(false);
let blurTimer = null;

const opcaoSelecionada = computed(() => {
    if (props.modelValue === '' || props.modelValue === null || props.modelValue === undefined) {
        return null;
    }
    return (props.options || []).find(
        (opt) => String(props.getOptionValue(opt)) === String(props.modelValue)
    ) || null;
});

function sincronizarTextoComSelecao() {
    if (aFiltrar.value || aberto.value) return;
    textoPesquisa.value = opcaoSelecionada.value
        ? props.getOptionLabel(opcaoSelecionada.value)
        : '';
}

watch(
    [() => props.modelValue, () => props.options],
    () => {
        sincronizarTextoComSelecao();
    },
    { immediate: true }
);

const opcoesFiltradas = computed(() => {
    const lista = props.options || [];
    const termo = textoPesquisa.value.trim().toLowerCase();

    if (!aFiltrar.value || !termo) {
        return lista;
    }

    return lista.filter((opt) =>
        String(props.getSearchText(opt)).toLowerCase().includes(termo)
    );
});

function aoFocar() {
    if (props.disabled) return;
    if (blurTimer) {
        clearTimeout(blurTimer);
        blurTimer = null;
    }
    aberto.value = true;
    aFiltrar.value = false;
}

function aoEscrever() {
    if (props.disabled) return;
    aberto.value = true;
    aFiltrar.value = true;

    if (!textoPesquisa.value.trim() && props.allowEmpty) {
        emit('update:modelValue', '');
        emit('change', null);
    }
}

function escolher(opt) {
    if (blurTimer) {
        clearTimeout(blurTimer);
        blurTimer = null;
    }
    const val = props.getOptionValue(opt);
    aFiltrar.value = false;
    aberto.value = false;
    textoPesquisa.value = props.getOptionLabel(opt);
    emit('update:modelValue', val);
    emit('change', opt);
}

function limpar() {
    if (props.disabled) return;
    if (blurTimer) {
        clearTimeout(blurTimer);
        blurTimer = null;
    }
    aFiltrar.value = false;
    aberto.value = false;
    textoPesquisa.value = '';
    emit('update:modelValue', '');
    emit('change', null);
}

function aoPerderFoco() {
    blurTimer = setTimeout(() => {
        aberto.value = false;
        aFiltrar.value = false;
        textoPesquisa.value = opcaoSelecionada.value
            ? props.getOptionLabel(opcaoSelecionada.value)
            : '';
    }, 180);
}

onBeforeUnmount(() => {
    if (blurTimer) clearTimeout(blurTimer);
});
</script>

<template>
    <div class="relative">
        <label v-if="label" class="block text-[11px] font-bold uppercase text-gray-500 mb-1">
            {{ label }}
        </label>

        <div class="relative flex items-center">
            <input
                type="text"
                v-model="textoPesquisa"
                :disabled="disabled"
                :placeholder="placeholder"
                autocomplete="off"
                @focus="aoFocar"
                @input="aoEscrever"
                @blur="aoPerderFoco"
                class="w-full px-3 py-2 pr-8 rounded-xl border border-gray-300 bg-white text-xs font-semibold text-obsidian disabled:bg-gray-100 disabled:text-gray-400 focus:border-obsidian focus:outline-none"
            >

            <button
                v-if="(textoPesquisa || modelValue) && !disabled"
                type="button"
                @mousedown.prevent="limpar"
                title="Limpar seleção"
                class="absolute right-2.5 text-gray-400 hover:text-crimson text-xs font-bold cursor-pointer"
            >
                ✕
            </button>
        </div>

        <div
            v-if="aberto && !disabled"
            class="absolute z-40 mt-1 w-full max-h-60 overflow-y-auto rounded-xl border border-gray-200 bg-white shadow-lg divide-y divide-gray-100"
        >
            <button
                v-if="allowEmpty"
                type="button"
                @mousedown.prevent="limpar"
                class="w-full px-3.5 py-2 text-left text-xs text-gray-500 hover:bg-gray-50 cursor-pointer"
            >
                {{ emptyOptionText }}
            </button>

            <div
                v-if="!opcoesFiltradas.length"
                class="px-3.5 py-3 text-xs text-gray-400 text-center"
            >
                Sem resultados para "{{ textoPesquisa }}".
            </div>

            <button
                v-for="(opt, idx) in opcoesFiltradas"
                :key="getOptionValue(opt) ?? idx"
                type="button"
                @mousedown.prevent="escolher(opt)"
                :class="String(modelValue) === String(getOptionValue(opt)) ? 'bg-crimson/10' : 'hover:bg-gray-50'"
                class="w-full px-3.5 py-2.5 text-left transition cursor-pointer flex items-center justify-between gap-2"
            >
                <div class="min-w-0">
                    <p class="font-display font-bold text-xs text-obsidian truncate">
                        {{ getOptionLabel(opt) }}
                    </p>
                    <p v-if="getOptionSublabel(opt)" class="text-[11px] text-gray-500 truncate">
                        {{ getOptionSublabel(opt) }}
                    </p>
                </div>

                <span
                    v-if="getOptionBadge(opt)"
                    class="px-2 py-0.5 rounded bg-gray-100 text-obsidian text-[10px] font-bold shrink-0"
                >
                    {{ getOptionBadge(opt) }}
                </span>
            </button>
        </div>
    </div>
</template>
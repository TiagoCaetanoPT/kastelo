<script setup>
import { onMounted, onUnmounted } from 'vue';

const props = defineProps({
    aberto: Boolean,
    fotoUrl: { type: String, default: null },
    nome: { type: String, default: '' },
    subtitulo: { type: String, default: '' },
});

const emit = defineEmits(['fechar']);

function onKeydown(e) {
    if (e.key === 'Escape' && props.aberto) {
        emit('fechar');
    }
}

onMounted(() => window.addEventListener('keydown', onKeydown));
onUnmounted(() => window.removeEventListener('keydown', onKeydown));
</script>

<template>
    <Teleport to="body">
        <Transition
            enter-active-class="transition ease-out duration-200"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition ease-in duration-150"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="aberto && fotoUrl"
                @click.self="$emit('fechar')"
                class="fixed inset-0 z-[110] flex items-center justify-center p-4 bg-obsidian/85 backdrop-blur-xs"
            >
                <div class="relative max-w-md w-full bg-white rounded-2xl shadow-2xl overflow-hidden border border-white/15">
                    <!-- Botão Fechar -->
                    <button
                        type="button"
                        @click="$emit('fechar')"
                        title="Fechar (Esc)"
                        class="absolute top-3 right-3 z-10 w-9 h-9 rounded-xl bg-obsidian/75 hover:bg-crimson text-white flex items-center justify-center text-sm font-bold shadow-lg transition cursor-pointer"
                    >
                        ✕
                    </button>

                    <!-- Fotografia Ampliada -->
                    <div class="bg-gray-950 flex items-center justify-center max-h-[70vh] overflow-hidden">
                        <img
                            :src="fotoUrl"
                            :alt="nome"
                            class="w-full h-auto max-h-[70vh] object-contain"
                        />
                    </div>

                    <!-- Identificação do Atleta -->
                    <div class="px-5 py-3.5 bg-white flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <p class="font-display font-bold text-base text-obsidian truncate">{{ nome }}</p>
                            <p v-if="subtitulo" class="text-xs text-gray-500 truncate">{{ subtitulo }}</p>
                        </div>
                        <button
                            type="button"
                            @click="$emit('fechar')"
                            class="px-3 py-1.5 rounded-xl bg-gray-100 hover:bg-gray-200 text-xs font-bold text-obsidian transition cursor-pointer shrink-0"
                        >
                            Fechar
                        </button>
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>
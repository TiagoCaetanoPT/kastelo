<script setup>
import { Link } from '@inertiajs/vue3';
import logoKastelo from '../../../images/logo_kastelo_bg_black.png';

defineProps({
    role: String,
    roleLabel: String,
    userName: String,
    canAdmin: Boolean,
    verMinhaConta: Boolean,
});

defineEmits(['toggle-conta']);
</script>

<template>
    <header class="bg-obsidian text-white border-b-4 border-crimson sticky top-0 z-30 shadow-md">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <img :src="logoKastelo" alt="K'astelo" class="h-10 w-10 object-contain rounded-lg">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="font-display font-bold text-sm sm:text-base tracking-wider">K'ASTELO DOJO</span>
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-stoneGold/20 text-stoneGold border border-stoneGold/30">
                            {{ role }}
                        </span>
                    </div>
                    <p class="text-[11px] text-gray-300 hidden sm:block">
                        {{ userName || 'Utilizador' }} • {{ roleLabel }}
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2 sm:gap-3">
                <button
                    type="button"
                    @click="$emit('toggle-conta')"
                    :class="verMinhaConta ? 'bg-stoneGold text-obsidian' : 'bg-white/10 hover:bg-white/20 text-white'"
                    class="px-3 py-2 rounded-xl text-xs font-bold transition cursor-pointer"
                >
                    {{ verMinhaConta ? '← Voltar ao Painel' : 'A Minha Conta' }}
                </button>
                <a v-if="canAdmin" :href="route('alunos.export')" class="hidden md:inline-block px-3 py-2 rounded-xl bg-white/10 hover:bg-white/20 text-xs font-semibold transition">
                    Exportar CSV
                </a>
                <Link :href="route('home')" class="hidden sm:inline-block px-3 py-2 rounded-xl bg-white/10 hover:bg-white/20 text-xs font-semibold transition">
                    Site Público
                </Link>
                <Link :href="route('logout')" method="post" as="button" class="px-3.5 py-2 rounded-xl bg-crimson hover:bg-crimson-hover text-xs font-bold transition cursor-pointer">
                    Sair
                </Link>
            </div>
        </div>
    </header>
</template>
<script setup>
import { Link } from '@inertiajs/vue3';
import logoKastelo from '../../images/logo_kastelo_bg_black.png';
</script>

<template>
    <div class="min-h-screen flex flex-col justify-center items-center px-4 py-8 bg-obsidian bg-arch-grid relative overflow-hidden">
        <!-- Brilhos subtis de ambiente -->
        <div class="absolute top-0 right-0 -translate-y-1/4 translate-x-1/4 w-96 h-96 rounded-full bg-crimson/15 blur-[100px] pointer-events-none"></div>
        <div class="absolute bottom-0 left-0 translate-y-1/4 -translate-x-1/4 w-96 h-96 rounded-full bg-stoneGold/10 blur-[100px] pointer-events-none"></div>

        <!-- Cartão Principal -->
        <div class="relative w-full max-w-md bg-white rounded-2xl shadow-2xl overflow-hidden border border-white/10">
            <!-- Cabeçalho Institucional K'astelo -->
            <div class="bg-obsidian p-7 text-center border-b-4 border-crimson">
                <Link :href="route('home')" class="inline-flex flex-col items-center group">
                    <div class="w-16 h-16 flex items-center justify-center mb-3">
                        <img :src="logoKastelo" alt="K'astelo - Karaté Leiria" class="h-full w-full object-contain rounded-xl">
                    </div>
                    <span class="font-display font-bold text-xl tracking-wider text-white leading-none">
                        K'ASTELO
                    </span>
                    <span class="text-[10px] font-semibold tracking-[0.24em] text-stoneGold uppercase mt-1.5">
                        Área Técnica • Karaté Leiria
                    </span>
                </Link>
            </div>

            <!-- Conteúdo do Formulário (Login / Recuperar Password) -->
            <div class="p-7 sm:p-8">
                <slot />
            </div>
        </div>

        <!-- Link de regresso ao site público -->
        <div class="relative mt-6 text-center">
            <Link :href="route('home')" class="text-xs font-medium text-gray-400 hover:text-white transition-colors">
                ← Voltar ao site institucional (karateleiria.pt)
            </Link>
        </div>
    </div>
</template>
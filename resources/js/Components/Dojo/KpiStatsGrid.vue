<script setup>
defineProps({
    role: String,
    canTech: Boolean,
    canAdmin: Boolean,
    kpis: Object,
    sessoesMes: Number,
    totalPedidos: Number,
});
</script>

<template>
    <section :class="role === 'diretor' ? 'grid-cols-2 lg:grid-cols-4' : 'grid-cols-2 lg:grid-cols-3'" class="grid gap-4">
        <div class="bg-white p-5 rounded-2xl border border-gray-200/80 shadow-sm">
            <p class="text-xs font-bold uppercase tracking-wider text-gray-400">Praticantes Inscritos</p>
            <p class="font-display font-bold text-3xl text-obsidian mt-1">{{ kpis.ativos }}</p>
            <p class="text-xs text-gray-500 mt-1">Ativos no dojo</p>
        </div>

        <template v-if="canTech">
            <div class="bg-white p-5 rounded-2xl border border-gray-200/80 shadow-sm">
                <p class="text-xs font-bold uppercase tracking-wider text-gray-400">Assiduidade Média</p>
                <p class="font-display font-bold text-3xl text-emerald-600 mt-1">{{ kpis.taxa }}%</p>
                <p class="text-xs text-gray-500 mt-1">{{ sessoesMes }} sessões este mês</p>
            </div>
            <div v-if="role === 'treinador'" class="bg-white p-5 rounded-2xl border border-gray-200/80 shadow-sm">
                <p class="text-xs font-bold uppercase tracking-wider text-gray-400">Aptos p/ Exame</p>
                <p class="font-display font-bold text-3xl text-stoneGold mt-1">{{ kpis.aptosExame }}</p>
                <p class="text-xs text-gray-500 mt-1">Prontos para graduação</p>
            </div>
        </template>

        <template v-if="canAdmin">
            <div class="bg-white p-5 rounded-2xl border border-gray-200/80 shadow-sm">
                <p class="text-xs font-bold uppercase tracking-wider text-gray-400">Valores em Atraso</p>
                <p class="font-display font-bold text-3xl text-crimson mt-1">{{ kpis.valorPendente }} €</p>
                <p class="text-xs text-gray-500 mt-1">{{ kpis.pendentes }} mensalidades pendentes</p>
            </div>
            <div class="bg-white p-5 rounded-2xl border border-gray-200/80 shadow-sm">
                <p class="text-xs font-bold uppercase tracking-wider text-gray-400">Ex-Alunos & Pedidos</p>
                <p class="font-display font-bold text-3xl text-stoneGold mt-1">{{ kpis.inativos }} / {{ totalPedidos }}</p>
                <p class="text-xs text-gray-500 mt-1">Inativos / Aulas experimentais</p>
            </div>
        </template>
    </section>
</template>
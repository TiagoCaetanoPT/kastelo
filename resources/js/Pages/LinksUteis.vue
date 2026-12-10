<script setup>
import { ref } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import logoKastelo from '../../images/logo_kastelo_bg_black.png';

const page = usePage();
const mobileMenuOpen = ref(false);

const linksInstitucionais = [
    {
        categoria: 'Federação Nacional',
        titulo: 'FNK-P — Federação Nacional de Karaté - Portugal',
        descricao: 'Calendário oficial de provas nacionais, comunicados, rankings, regulamentos federativos e listas de clubes filiados em Portugal.',
        url: 'https://www.fnkp.pt/',
        badge: 'Oficial Portugal'
    },
    {
        categoria: 'Arbitragem & Regras',
        titulo: 'WKF — World Karate Federation (Regras de Competição)',
        descricao: 'Regras oficiais internacionais de Kumite e Kata, critérios de pontuação, categorias etárias e atualizações de arbitragem.',
        url: 'https://www.wkf.net/structure-statutes-rules',
        badge: 'Regulamento WKF'
    },
    {
        categoria: 'Associação & Formação',
        titulo: 'ANAM — Associação Nacional de Artes Marciais',
        descricao: 'Programas técnicos de graduação (kyu e dan), estágios nacionais e formação técnica contínua.',
        url: 'https://www.fnkp.pt/',
        badge: 'Programa Técnico'
    }
];
</script>

<template>
    <Head title="Links Úteis & Ferramentas | K'astelo - Karaté Leiria" />

    <div class="min-h-screen flex flex-col bg-offwhite text-obsidian selection:bg-crimson selection:text-white overflow-x-hidden">
        <!-- HEADER -->
        <header class="sticky top-0 z-50 bg-obsidian/95 backdrop-blur-md border-b border-white/10">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex items-center justify-between h-20">
                    <!-- Brand -->
                    <Link :href="route('home')" class="flex items-center gap-3.5 group focus:outline-none">
                        <div class="relative w-11 h-11 flex items-center justify-center">
                            <img :src="logoKastelo" alt="K'astelo - Karaté Leiria" class="h-full w-full object-contain rounded-lg">
                        </div>
                        <div class="flex flex-col">
                            <span class="font-display font-bold text-xl tracking-wider text-white leading-none">K'ASTELO</span>
                            <span class="text-[10px] font-semibold tracking-[0.24em] text-stoneGold uppercase mt-1">Karaté Leiria</span>
                        </div>
                    </Link>

                    <!-- Desktop Nav -->
                    <nav class="hidden lg:flex items-center gap-7">
                        <Link :href="`${route('home')}#escola`" class="text-sm font-medium text-gray-300 hover:text-white transition-colors">A Escola</Link>
                        <Link :href="`${route('home')}#modalidades`" class="text-sm font-medium text-gray-300 hover:text-white transition-colors">Modalidades</Link>
                        <Link :href="`${route('home')}#horarios`" class="text-sm font-medium text-gray-300 hover:text-white transition-colors">Horários & Locais</Link>
                        <Link :href="`${route('home')}#faq`" class="text-sm font-medium text-gray-300 hover:text-white transition-colors">FAQ</Link>
                        <Link :href="route('links-uteis')" class="text-sm font-semibold text-white border-b-2 border-crimson pb-0.5">
                            Links Úteis
                        </Link>
                    </nav>

                    <!-- Desktop CTA + Área Técnica -->
                    <div class="flex items-center gap-2.5">
                        <Link :href="`${route('home')}#contactos`" class="hidden sm:inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-crimson hover:bg-crimson-hover text-white text-sm font-semibold tracking-tight transition-all shadow-lg shadow-crimson/20">
                            <span>Agendar Aula Experimental</span>
                        </Link>

                        <Link :href="page.props.auth?.user ? route('dashboard') : route('login')"
                              class="hidden md:inline-flex items-center px-3.5 py-2.5 rounded-xl bg-white/5 hover:bg-white/10 text-stoneGold border border-white/15 text-xs font-semibold transition-all">
                            {{ page.props.auth?.user ? 'Painel Dojo' : 'Área Técnica' }}
                        </Link>

                        <button type="button" @click="mobileMenuOpen = !mobileMenuOpen" class="lg:hidden p-2.5 rounded-xl text-gray-300 hover:text-white hover:bg-white/5 border border-white/10 transition-colors">
                            <svg v-if="!mobileMenuOpen" class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                            </svg>
                            <svg v-else class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Mobile Menu -->
            <div v-if="mobileMenuOpen" class="lg:hidden bg-slateDark border-b border-white/10">
                <div class="px-4 pt-3 pb-6 space-y-2">
                    <Link :href="route('home')" class="block px-4 py-3 rounded-xl text-base font-medium text-gray-200 hover:bg-white/5 hover:text-white">← Página Inicial</Link>
                    <Link :href="`${route('home')}#modalidades`" class="block px-4 py-3 rounded-xl text-base font-medium text-gray-200 hover:bg-white/5 hover:text-white">Modalidades & Escalões</Link>
                    <Link :href="`${route('home')}#horarios`" class="block px-4 py-3 rounded-xl text-base font-medium text-gray-200 hover:bg-white/5 hover:text-white">Horários & Locais</Link>
                    <Link :href="route('links-uteis')" @click="mobileMenuOpen = false" class="block px-4 py-3 rounded-xl text-base font-bold text-white bg-white/5">Links Úteis & Ferramentas</Link>
                    <Link :href="page.props.auth?.user ? route('dashboard') : route('login')" class="block px-4 py-3 rounded-xl text-base font-medium text-stoneGold hover:bg-white/5">
                        {{ page.props.auth?.user ? 'Painel Dojo' : 'Área Técnica' }}
                    </Link>
                </div>
            </div>
        </header>

        <!-- HERO DA SUBPÁGINA -->
        <section class="bg-obsidian bg-arch-grid text-white py-14 sm:py-20 border-b border-white/10 relative overflow-hidden">
            <div class="absolute top-0 right-0 -translate-y-1/4 translate-x-1/4 w-[420px] h-[420px] rounded-full bg-crimson/15 blur-[110px] pointer-events-none"></div>

            <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
                <div class="flex items-center gap-2 text-xs text-gray-400">
                    <Link :href="route('home')" class="hover:text-white transition-colors">Início</Link>
                    <span>/</span>
                    <span class="text-stoneGold font-semibold">Links Úteis & Ferramentas</span>
                </div>

                <h1 class="font-display font-bold text-3xl sm:text-5xl tracking-tight text-white">
                    Links Úteis & Ferramentas
                </h1>
                <p class="text-gray-300 text-base sm:text-lg max-w-2xl leading-relaxed">
                    Recursos digitais gratuitos desenvolvidos pela <strong class="text-white">K'astelo - Karaté Leiria</strong> para a comunidade, além das ligações oficiais das entidades federativas.
                </p>
            </div>
        </section>

        <!-- CONTEÚDO PRINCIPAL -->
        <main class="flex-1 py-14 sm:py-20">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-12">
                <!-- Ferramentas Gratuitas K'astelo -->
                <div>
                    <span class="text-xs font-bold uppercase tracking-[0.2em] text-crimson">Aplicações Web Gratuitas</span>
                    <h2 class="font-display font-bold text-2xl sm:text-3xl text-obsidian mt-1 mb-6">
                        Ferramentas de Treino & Competição
                    </h2>

                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                        <!-- 1. Scoreboard de Kumite -->
                        <div class="rounded-2xl bg-obsidian text-white p-6 sm:p-8 border border-white/10 shadow-xl relative overflow-hidden flex flex-col justify-between gap-6">
                            <div class="absolute -right-12 -top-12 w-56 h-56 rounded-full bg-crimson/20 blur-3xl pointer-events-none"></div>

                            <div class="relative space-y-3">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="px-2.5 py-1 rounded-lg bg-crimson text-white text-[11px] font-bold uppercase tracking-wider">
                                        Competição WKF
                                    </span>
                                    <span class="px-2.5 py-1 rounded-lg bg-white/10 text-stoneGold text-[11px] font-semibold">
                                        Aka vs Ao • Senshu
                                    </span>
                                </div>

                                <h3 class="font-display font-bold text-2xl text-white">
                                    Scoreboard de Kumite — Marcador de Combates
                                </h3>

                                <p class="text-gray-300 text-sm leading-relaxed">
                                    Marcador digital gratuito para dojos, treinadores e atletas. Inclui cronómetro configurável, pontuação <strong class="text-white">Ippon / Waza-ari / Yuko</strong>, <strong class="text-stoneGold">Senshu</strong>, controlo de faltas (C1–H), aviso sonoro de <em>Atoshi Baraku</em> e atalhos de teclado.
                                </p>
                            </div>

                            <div class="relative pt-2 flex items-center justify-between gap-4">
                                <Link
                                    :href="route('scoreboard')"
                                    class="inline-flex items-center justify-center gap-2 px-5 py-3.5 rounded-xl bg-crimson hover:bg-crimson-hover text-white font-display font-bold text-sm shadow-lg shadow-crimson/25 transition-all active:scale-[0.98]"
                                >
                                    <span>Abrir Scoreboard Kumite</span>
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                                    </svg>
                                </Link>
                                <span class="text-[11px] text-gray-400 text-right">
                                    Sem registo • Acesso livre
                                </span>
                            </div>
                        </div>

                        <!-- 2. Cronómetro HIIT / Tabata Dojo -->
                        <div class="rounded-2xl bg-obsidian text-white p-6 sm:p-8 border border-white/10 shadow-xl relative overflow-hidden flex flex-col justify-between gap-6">
                            <div class="absolute -right-12 -top-12 w-56 h-56 rounded-full bg-stoneGold/15 blur-3xl pointer-events-none"></div>

                            <div class="relative space-y-3">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="px-2.5 py-1 rounded-lg bg-stoneGold text-obsidian text-[11px] font-bold uppercase tracking-wider">
                                        Preparação Física
                                    </span>
                                    <span class="px-2.5 py-1 rounded-lg bg-white/10 text-gray-200 text-[11px] font-semibold">
                                        Tabata • Kumite • Saco
                                    </span>
                                </div>

                                <h3 class="font-display font-bold text-2xl text-white">
                                    Cronómetro HIIT / Tabata & Intervalos Dojo
                                </h3>

                                <p class="text-gray-300 text-sm leading-relaxed">
                                    Temporizador de rondas e intervalos para treinos no tatami: inclui presets de <strong class="text-white">Tabata, Kumite Explosivo, Saco e Circuito</strong>, contagem sonora de transição e modo ecrã inteiro.
                                </p>
                            </div>

                            <div class="relative pt-2 flex items-center justify-between gap-4">
                                <Link
                                    :href="route('cronometro')"
                                    class="inline-flex items-center justify-center gap-2 px-5 py-3.5 rounded-xl bg-stoneGold hover:bg-stoneGold/90 text-obsidian font-display font-bold text-sm shadow-lg transition-all active:scale-[0.98]"
                                >
                                    <span>Abrir Cronómetro Dojo</span>
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                                    </svg>
                                </Link>
                                <span class="text-[11px] text-gray-400 text-right">
                                    PC, Tablet & Projetor
                                </span>
                            </div>
                        </div>

                        <!-- 3. Sorteador de Chaves / Brackets -->
                        <div class="rounded-2xl bg-obsidian text-white p-6 sm:p-8 border border-white/10 shadow-xl relative overflow-hidden flex flex-col justify-between gap-6">
                            <div class="absolute -right-12 -top-12 w-56 h-56 rounded-full bg-crimson/15 blur-3xl pointer-events-none"></div>
                        
                            <div class="relative space-y-3">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="px-2.5 py-1 rounded-lg bg-white/15 text-white text-[11px] font-bold uppercase tracking-wider">
                                        Torneios & Estágios
                                    </span>
                                    <span class="px-2.5 py-1 rounded-lg bg-white/10 text-stoneGold text-[11px] font-semibold">
                                        Bracket • Pool
                                    </span>
                                </div>
                            
                                <h3 class="font-display font-bold text-2xl text-white">
                                    Sorteador de Chaves & Brackets
                                </h3>
                            
                                <p class="text-gray-300 text-sm leading-relaxed">
                                    Gere quadros eliminatórios com distribuição automática de BYEs ou grupos todos-contra-todos, separação por polos e impressão em PDF.
                                </p>
                            </div>
                        
                            <div class="relative pt-2 flex items-center justify-between gap-4">
                                <Link
                                    :href="route('sorteador')"
                                    class="inline-flex items-center justify-center gap-2 px-5 py-3.5 rounded-xl bg-white hover:bg-gray-100 text-obsidian font-display font-bold text-sm shadow-lg transition-all active:scale-[0.98]"
                                >
                                    <span>Abrir Sorteador</span>
                                    <span>→</span>
                                </Link>
                                <span class="text-[11px] text-gray-400 text-right">
                                    Imprimível
                                </span>
                            </div>
                        </div>

                        <!-- 4. Calculadora de Escalões FNK-P / WKF -->
                        <div class="rounded-2xl bg-obsidian text-white p-6 sm:p-8 border border-white/10 shadow-xl relative overflow-hidden flex flex-col justify-between gap-6">
                            <div class="absolute -right-12 -top-12 w-56 h-56 rounded-full bg-stoneGold/15 blur-3xl pointer-events-none"></div>
                        
                            <div class="relative space-y-3">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="px-2.5 py-1 rounded-lg bg-crimson text-white text-[11px] font-bold uppercase tracking-wider">
                                        Atletas & Pais
                                    </span>
                                    <span class="px-2.5 py-1 rounded-lg bg-white/10 text-stoneGold text-[11px] font-semibold">
                                        FNK-P • WKF
                                    </span>
                                </div>
                            
                                <h3 class="font-display font-bold text-2xl text-white">
                                    Calculadora de Escalões Competitivos
                                </h3>
                            
                                <p class="text-gray-300 text-sm leading-relaxed">
                                    Introduza o ano de nascimento para saber o escalão oficial (<strong class="text-white">Infantil a Sénior</strong>), tempo de combate, categorias de peso e proteções obrigatórias.
                                </p>
                            </div>
                        
                            <div class="relative pt-2 flex items-center justify-between gap-4">
                                <Link
                                    :href="route('escaloes')"
                                    class="inline-flex items-center justify-center gap-2 px-5 py-3.5 rounded-xl bg-crimson hover:bg-crimson-hover text-white font-display font-bold text-sm shadow-lg shadow-crimson/25 transition-all active:scale-[0.98]"
                                >
                                    <span>Consultar Escalão</span>
                                    <span>→</span>
                                </Link>
                                <span class="text-[11px] text-gray-400 text-right">
                                    Época Atualizada
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Ligações Institucionais -->
                <div>
                    <span class="text-xs font-bold uppercase tracking-[0.2em] text-crimson">Enquadramento Oficial</span>
                    <h2 class="font-display font-bold text-2xl sm:text-3xl text-obsidian mt-1 mb-6">
                        Federações & Regulamentos
                    </h2>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <a
                            v-for="item in linksInstitucionais"
                            :key="item.titulo"
                            :href="item.url"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="group p-6 rounded-2xl bg-white border border-gray-200/90 hover:border-obsidian/40 shadow-2xs hover:shadow-md transition-all flex flex-col justify-between gap-4"
                        >
                            <div class="space-y-2.5">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-[11px] font-bold uppercase tracking-wider text-crimson">
                                        {{ item.categoria }}
                                    </span>
                                    <span class="px-2 py-0.5 rounded bg-gray-100 text-gray-600 text-[10px] font-bold">
                                        {{ item.badge }}
                                    </span>
                                </div>

                                <h3 class="font-display font-bold text-lg text-obsidian group-hover:text-crimson transition-colors">
                                    {{ item.titulo }}
                                </h3>

                                <p class="text-xs sm:text-sm text-gray-600 leading-relaxed">
                                    {{ item.descricao }}
                                </p>
                            </div>

                            <div class="pt-3 border-t border-gray-100 flex items-center justify-between text-xs font-bold text-obsidian group-hover:text-crimson transition-colors">
                                <span>Visitar página oficial</span>
                                <span>↗</span>
                            </div>
                        </a>
                    </div>
                </div>
            </div>
        </main>

        <!-- FOOTER -->
        <footer class="bg-obsidian text-gray-400 border-t border-white/10 py-10">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs">
                <p>© {{ new Date().getFullYear() }} K'astelo - Karaté Leiria (karateleiria.pt). Todos os direitos reservados.</p>
                <div class="flex flex-wrap items-center gap-4">
                    <Link :href="route('home')" class="hover:text-white transition-colors">← Voltar à Página Inicial</Link>
                    <Link :href="route('scoreboard')" class="text-stoneGold hover:text-white font-semibold transition-colors">Scoreboard Kumite</Link>
                    <Link :href="route('cronometro')" class="text-stoneGold hover:text-white font-semibold transition-colors">Cronómetro Dojo</Link>
                </div>
            </div>
        </footer>
    </div>
</template>
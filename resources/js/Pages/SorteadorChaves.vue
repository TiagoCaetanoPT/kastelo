<script setup>
import { ref, computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import logoKastelo from '../../images/logo_kastelo_bg_black.png';

// =========================================================================
// 1. CONFIGURAÇÃO DO TORNEIO & PARTICIPANTES
// =========================================================================
const nomeTorneio = ref("Torneio Interno K'astelo • Escalão Juvenil");
const formato = ref('bracket'); // 'bracket' (Árvore Eliminatória) | 'pool' (Todos contra Todos)
const usarRepescagem = ref(true); // Repescagem oficial WKF (2 Bronzes)
const evitarMesmoPolo = ref(true);

const novoNome = ref('');
const novoPolo = ref('Leiria');
const listaEmMassa = ref('');
const mostrarImportacaoMassa = ref(false);

const participantes = ref([
    { id: 1, nome: 'Afonso Silva', polo: 'Leiria' },
    { id: 2, nome: 'Beatriz Costa', polo: 'Maceira' },
    { id: 3, nome: 'Diogo Martins', polo: 'Leiria' },
    { id: 4, nome: 'Inês Ferreira', polo: 'Maceira' },
    { id: 5, nome: 'Martim Oliveira', polo: 'Leiria' },
    { id: 6, nome: 'Sofia Rodrigues', polo: 'Maceira' },
    { id: 7, nome: 'Tomás Pereira', polo: 'Leiria' },
    { id: 8, nome: 'Matilde Sousa', polo: 'Maceira' },
]);

let proximoId = 9;

function adicionarParticipante() {
    const nome = novoNome.value.trim();
    if (!nome) return;
    participantes.value.push({
        id: proximoId++,
        nome,
        polo: novoPolo.value.trim() || 'Leiria',
    });
    novoNome.value = '';
}

function importarEmMassa() {
    const linhas = listaEmMassa.value
        .split('\n')
        .map((l) => l.trim())
        .filter(Boolean);

    linhas.forEach((linha) => {
        const partes = linha.split(/[-|;]/);
        const nome = partes[0]?.trim();
        const polo = partes[1]?.trim() || novoPolo.value.trim() || 'Leiria';
        if (nome) {
            participantes.value.push({
                id: proximoId++,
                nome,
                polo,
            });
        }
    });

    listaEmMassa.value = '';
    mostrarImportacaoMassa.value = false;
}

function removerParticipante(id) {
    participantes.value = participantes.value.filter((p) => p.id !== id);
}

function limparLista() {
    participantes.value = [];
    rondasBracket.value = [];
    jogosPool.value = [];
    repescagemA.value = [];
    repescagemB.value = [];
}

function carregarExemplo(qtd) {
    const exemplos = [
        { nome: 'Afonso Silva', polo: 'Leiria' },
        { nome: 'Beatriz Costa', polo: 'Maceira' },
        { nome: 'Diogo Martins', polo: 'Leiria' },
        { nome: 'Inês Ferreira', polo: 'Maceira' },
        { nome: 'Martim Oliveira', polo: 'Leiria' },
        { nome: 'Sofia Rodrigues', polo: 'Maceira' },
        { nome: 'Tomás Pereira', polo: 'Leiria' },
        { nome: 'Matilde Sousa', polo: 'Maceira' },
        { nome: 'Rodrigo Almeida', polo: 'Leiria' },
        { nome: 'Leonor Santos', polo: 'Maceira' },
        { nome: 'Gonçalo Marques', polo: 'Leiria' },
        { nome: 'Carolina Pinto', polo: 'Maceira' },
        { nome: 'Tiago Mendes', polo: 'Leiria' },
        { nome: 'Mariana Lopes', polo: 'Maceira' },
        { nome: 'Pedro Carvalho', polo: 'Leiria' },
        { nome: 'Francisca Neves', polo: 'Maceira' },
    ];
    participantes.value = exemplos.slice(0, qtd).map((item, idx) => ({
        id: idx + 1,
        ...item,
    }));
    proximoId = qtd + 1;
    sortearChaves();
}

// =========================================================================
// 2. ALGORITMO DE SORTEIO (BARALHAR + SEPARAR POLOS + DISTRIBUIR BYES)
// =========================================================================
function baralharArray(arr) {
    const copia = [...arr];
    for (let i = copia.length - 1; i > 0; i--) {
        const j = Math.floor(Math.random() * (i + 1));
        [copia[i], copia[j]] = [copia[j], copia[i]];
    }
    return copia;
}

function ordenarEvitandoMesmoPolo(lista) {
    const baralhada = baralharArray(lista);
    if (!evitarMesmoPolo.value || baralhada.length < 3) return baralhada;

    const grupos = {};
    baralhada.forEach((atleta) => {
        const chave = (atleta.polo || 'Geral').toLowerCase();
        if (!grupos[chave]) grupos[chave] = [];
        grupos[chave].push(atleta);
    });

    const filas = Object.values(grupos).sort((a, b) => b.length - a.length);
    const resultado = [];
    let adicionou = true;

    while (adicionou) {
        adicionou = false;
        for (const fila of filas) {
            if (fila.length > 0) {
                resultado.push(fila.shift());
                adicionou = true;
            }
        }
    }
    return resultado;
}

// =========================================================================
// 3. MODO ÁRVORE ELIMINATÓRIA (BRACKET) + REPESCAGENS WKF
// =========================================================================
const rondasBracket = ref([]);
const repescagemA = ref([]); // Combates de repescagem do lado superior (Finalista AKA)
const repescagemB = ref([]); // Combates de repescagem do lado inferior (Finalista AO)

function nomeRonda(totalRondas, indiceRonda) {
    const restantes = totalRondas - indiceRonda;
    if (restantes === 1) return 'Final';
    if (restantes === 2) return 'Meias-Finais';
    if (restantes === 3) return 'Quartos de Final';
    if (restantes === 4) return 'Oitavos de Final';
    return `Ronda ${indiceRonda + 1}`;
}

function gerarBracket() {
    const n = participantes.value.length;
    if (n < 2) {
        alert('Adicione pelo menos 2 atletas para gerar a árvore.');
        return;
    }

    let tamanhoChave = 2;
    while (tamanhoChave < n) tamanhoChave *= 2;

    const totalRondas = Math.log2(tamanhoChave);
    const numByes = tamanhoChave - n;
    const atletasOrdenados = ordenarEvitandoMesmoPolo(participantes.value);

    const numCombatesR1 = tamanhoChave / 2;
    let numeroCombateGlobal = 1;

    const combatesR1 = Array.from({ length: numCombatesR1 }, (_, idx) => ({
        id: `R0-M${idx}`,
        numero: numeroCombateGlobal++,
        rondaIdx: 0,
        matchIdx: idx,
        aka: null,
        ao: null,
        vencedor: null,
        isBye: false,
    }));

    const indicesBye = [];
    for (let i = 0; i < numCombatesR1; i += 2) indicesBye.push(i);
    for (let i = 1; i < numCombatesR1; i += 2) indicesBye.push(i);

    const setCombatesComBye = new Set(indicesBye.slice(0, numByes));

    let cursorAtleta = 0;
    combatesR1.forEach((combate, idx) => {
        combate.aka = atletasOrdenados[cursorAtleta++] || null;
        if (setCombatesComBye.has(idx)) {
            combate.ao = { id: `bye-${idx}`, nome: 'BYE', polo: '—', isBye: true };
            combate.isBye = true;
            combate.vencedor = 'aka';
        } else {
            combate.ao = atletasOrdenados[cursorAtleta++] || null;
        }
    });

    const todasRondas = [combatesR1];

    for (let r = 1; r < totalRondas; r++) {
        const qtdCombates = tamanhoChave / Math.pow(2, r + 1);
        const ronda = Array.from({ length: qtdCombates }, (_, idx) => ({
            id: `R${r}-M${idx}`,
            numero: numeroCombateGlobal++,
            rondaIdx: r,
            matchIdx: idx,
            aka: null,
            ao: null,
            vencedor: null,
            isBye: false,
        }));
        todasRondas.push(ronda);
    }

    rondasBracket.value = todasRondas;
    repescagemA.value = [];
    repescagemB.value = [];

    combatesR1.forEach((combate) => {
        if (combate.isBye && combate.vencedor === 'aka') {
            propagarVencedor(0, combate.matchIdx, combate.aka);
        }
    });
}

function selecionarVencedorBracket(rondaIdx, matchIdx, lado) {
    const combate = rondasBracket.value[rondaIdx]?.[matchIdx];
    if (!combate || combate.isBye) return;

    const atletaVencedor = lado === 'aka' ? combate.aka : combate.ao;
    if (!atletaVencedor || atletaVencedor.isBye) return;

    combate.vencedor = lado;
    propagarVencedor(rondaIdx, matchIdx, atletaVencedor);
    recalcularRepescagens();
}

function propagarVencedor(rondaIdx, matchIdx, atleta) {
    const proximaRondaIdx = rondaIdx + 1;
    if (!rondasBracket.value[proximaRondaIdx]) return;

    const proximoMatchIdx = Math.floor(matchIdx / 2);
    const proximoCombate = rondasBracket.value[proximaRondaIdx][proximoMatchIdx];
    const ehSlotAka = matchIdx % 2 === 0;

    if (ehSlotAka) {
        proximoCombate.aka = atleta;
    } else {
        proximoCombate.ao = atleta;
    }

    proximoCombate.vencedor = null;
    limparRondasSeguintes(proximaRondaIdx, proximoMatchIdx);
}

function limparRondasSeguintes(rondaIdx, matchIdx) {
    const segRonda = rondaIdx + 1;
    if (!rondasBracket.value[segRonda]) return;
    const segMatch = Math.floor(matchIdx / 2);
    const combate = rondasBracket.value[segRonda][segMatch];
    if (matchIdx % 2 === 0) combate.aka = null;
    else combate.ao = null;
    combate.vencedor = null;
    limparRondasSeguintes(segRonda, segMatch);
}

// =========================================================================
// LÓGICA DE REPESCAGEM OFICIAL WKF (ESCADA POR FINALISTA)
// =========================================================================
function obterDerrotadosPorFinalista(finalista) {
    if (!finalista || finalista.isBye) return [];
    const derrotados = [];

    // Percorre da 1.ª ronda até às meias-finais (exclui a Final)
    for (let r = 0; r < rondasBracket.value.length - 1; r++) {
        const ronda = rondasBracket.value[r];
        for (const combate of ronda) {
            if (!combate.vencedor || combate.isBye) continue;
            const vencedor = combate.vencedor === 'aka' ? combate.aka : combate.ao;
            const perdedor = combate.vencedor === 'aka' ? combate.ao : combate.aka;

            if (vencedor?.id === finalista.id && perdedor && !perdedor.isBye) {
                derrotados.push({
                    atleta: perdedor,
                    rondaOrigem: nomeRonda(rondasBracket.value.length, r),
                });
            }
        }
    }
    return derrotados;
}

function construirEscadaRepescagem(derrotados, prefixoId, listaAnterior = []) {
    if (derrotados.length === 0) return [];

    // Caso especial: apenas 1 derrotado (ex.: chave de 4 atletas sem derrotas anteriores) -> Bronze direto
    if (derrotados.length === 1) {
        return [
            {
                id: `${prefixoId}-DIRECT`,
                titulo: 'Bronze Direto (Sem Repescagem Prévia)',
                aka: derrotados[0].atleta,
                origemAka: derrotados[0].rondaOrigem,
                ao: null,
                origemAo: null,
                vencedor: 'aka',
                isDireto: true,
            },
        ];
    }

    // Constrói escada sequencial WKF: (R1 vs R2) -> vencedor vs R3 -> ... -> Disputa pelo Bronze
    const combates = [];
    const totalEtapas = derrotados.length - 1;

    for (let i = 0; i < totalEtapas; i++) {
        const isDisputaBronze = i === totalEtapas - 1;
        const combateAnterior = i > 0 ? combates[i - 1] : null;
        const existente = listaAnterior[i];

        const aka = i === 0
            ? derrotados[0].atleta
            : (combateAnterior?.vencedor === 'aka'
                ? combateAnterior.aka
                : combateAnterior?.vencedor === 'ao'
                    ? combateAnterior.ao
                    : null);

        const origemAka = i === 0 ? derrotados[0].rondaOrigem : 'Venc. Repescagem';
        const ao = derrotados[i + 1].atleta;
        const origemAo = derrotados[i + 1].rondaOrigem;

        // Preserva o vencedor se os dois atletas do combate não mudaram
        let vencedorPreservado = null;
        if (
            existente?.vencedor &&
            existente.aka?.id === aka?.id &&
            existente.ao?.id === ao?.id
        ) {
            vencedorPreservado = existente.vencedor;
        }

        combates.push({
            id: `${prefixoId}-M${i}`,
            titulo: isDisputaBronze ? 'Disputa pelo 3.º Lugar (Bronze)' : `Repescagem • Ronda ${i + 1}`,
            aka,
            origemAka,
            ao,
            origemAo,
            vencedor: vencedorPreservado,
            isDireto: false,
        });
    }

    return combates;
}

function recalcularRepescagens() {
    if (!usarRepescagem.value || rondasBracket.value.length < 2) {
        repescagemA.value = [];
        repescagemB.value = [];
        return;
    }

    const finalRonda = rondasBracket.value[rondasBracket.value.length - 1];
    const combateFinal = finalRonda?.[0];

    const finalistaA = combateFinal?.aka && !combateFinal.aka.isBye ? combateFinal.aka : null;
    const finalistaB = combateFinal?.ao && !combateFinal.ao.isBye ? combateFinal.ao : null;

    repescagemA.value = finalistaA
        ? construirEscadaRepescagem(obterDerrotadosPorFinalista(finalistaA), 'REPA', repescagemA.value)
        : [];

    repescagemB.value = finalistaB
        ? construirEscadaRepescagem(obterDerrotadosPorFinalista(finalistaB), 'REPB', repescagemB.value)
        : [];
}

function selecionarVencedorRepescagem(grupo, idx, lado) {
    const lista = grupo === 'A' ? repescagemA.value : repescagemB.value;
    const combate = lista[idx];
    if (!combate || combate.isDireto || !combate.aka || !combate.ao) return;

    combate.vencedor = lado;

    // Limpa os combates seguintes da escada antes de recalcular
    for (let j = idx + 1; j < lista.length; j++) {
        lista[j].vencedor = null;
    }
    recalcularRepescagens();
}

// Agrupa cada ronda em pares de combates [combateSuperior, combateInferior]
const paresPorRonda = computed(() => {
    return rondasBracket.value.map((ronda) => {
        const pares = [];
        for (let i = 0; i < ronda.length; i += 2) {
            pares.push({
                top: ronda[i],
                bottom: ronda[i + 1] || null,
            });
        }
        return pares;
    });
});

// Pódio Oficial (com ou sem repescagens)
const podioBracket = computed(() => {
    if (rondasBracket.value.length === 0) return null;
    const finalRonda = rondasBracket.value[rondasBracket.value.length - 1];
    const combateFinal = finalRonda?.[0];
    if (!combateFinal?.vencedor) return null;

    const primeiro = combateFinal.vencedor === 'aka' ? combateFinal.aka : combateFinal.ao;
    const segundo = combateFinal.vencedor === 'aka' ? combateFinal.ao : combateFinal.aka;

    const terceiros = [];

    if (usarRepescagem.value && rondasBracket.value.length >= 2) {
        // Bronze 1 (Repescagem A)
        const ultimoA = repescagemA.value[repescagemA.value.length - 1];
        if (ultimoA?.vencedor) {
            const bronzeA = ultimoA.vencedor === 'aka' ? ultimoA.aka : ultimoA.ao;
            if (bronzeA) terceiros.push(bronzeA);
        }
        // Bronze 2 (Repescagem B)
        const ultimoB = repescagemB.value[repescagemB.value.length - 1];
        if (ultimoB?.vencedor) {
            const bronzeB = ultimoB.vencedor === 'aka' ? ultimoB.aka : ultimoB.ao;
            if (bronzeB) terceiros.push(bronzeB);
        }
    } else if (rondasBracket.value.length >= 2) {
        // Sem repescagem: os dois derrotados das meias-finais ficam em 3.º ex-aequo
        const meias = rondasBracket.value[rondasBracket.value.length - 2];
        meias.forEach((m) => {
            if (m.vencedor && !m.isBye) {
                const perdedor = m.vencedor === 'aka' ? m.ao : m.aka;
                if (perdedor && !perdedor.isBye) terceiros.push(perdedor);
            }
        });
    }

    return { primeiro, segundo, terceiros };
});

// =========================================================================
// 4. MODO POOL / TODOS CONTRA TODOS (ROUND ROBIN)
// =========================================================================
const jogosPool = ref([]);

function gerarPool() {
    const n = participantes.value.length;
    if (n < 2) {
        alert('Adicione pelo menos 2 atletas para gerar a Pool.');
        return;
    }

    const lista = baralharArray(participantes.value);
    const confrontos = [];
    let num = 1;

    for (let i = 0; i < lista.length; i++) {
        for (let j = i + 1; j < lista.length; j++) {
            confrontos.push({
                id: num++,
                aka: lista[i],
                ao: lista[j],
                resultado: null,
            });
        }
    }

    jogosPool.value = baralharArray(confrontos);
}

const classificacaoPool = computed(() => {
    const tabela = {};
    participantes.value.forEach((p) => {
        tabela[p.id] = {
            ...p,
            jogos: 0,
            vitorias: 0,
            empates: 0,
            derrotas: 0,
            pontos: 0,
        };
    });

    jogosPool.value.forEach((j) => {
        if (!j.resultado) return;
        const a = tabela[j.aka.id];
        const b = tabela[j.ao.id];
        if (!a || !b) return;

        a.jogos += 1;
        b.jogos += 1;

        if (j.resultado === 'aka') {
            a.vitorias += 1;
            a.pontos += 3;
            b.derrotas += 1;
        } else if (j.resultado === 'ao') {
            b.vitorias += 1;
            b.pontos += 3;
            a.derrotas += 1;
        } else if (j.resultado === 'empate') {
            a.empates += 1;
            b.empates += 1;
            a.pontos += 1;
            b.pontos += 1;
        }
    });

    return Object.values(tabela).sort((x, y) => {
        if (y.pontos !== x.pontos) return y.pontos - x.pontos;
        return y.vitorias - x.vitorias;
    });
});

// =========================================================================
// 5. AÇÃO PRINCIPAL DE SORTEIO & IMPRESSÃO
// =========================================================================
function sortearChaves() {
    if (formato.value === 'bracket') {
        gerarBracket();
    } else {
        gerarPool();
    }
}

function imprimirChaves() {
    window.print();
}

sortearChaves();
</script>

<template>
    <Head title="Árvore & Sorteador de Torneio (WKF) | K'astelo - Karaté Leiria" />

    <div class="min-h-screen flex flex-col bg-offwhite text-obsidian selection:bg-crimson selection:text-white overflow-x-hidden">
        <!-- HEADER (Oculto na impressão) -->
        <header class="print:hidden sticky top-0 z-50 bg-obsidian/95 backdrop-blur-md border-b border-white/10">
            <div class="max-w-[1600px] mx-auto px-4 sm:px-6 lg:px-8 h-18 py-3 flex items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <Link :href="route('links-uteis')" class="flex items-center gap-2.5">
                        <img :src="logoKastelo" alt="K'astelo" class="w-10 h-10 object-contain rounded-lg">
                        <div>
                            <span class="font-display font-bold text-lg tracking-wider text-white block leading-none">K'ASTELO</span>
                            <span class="text-[9px] font-semibold tracking-[0.22em] text-stoneGold uppercase">Árvore & Repescagens</span>
                        </div>
                    </Link>
                </div>

                <div class="flex items-center gap-2.5">
                    <Link :href="route('links-uteis')" class="px-3.5 py-2 rounded-xl bg-white/5 hover:bg-white/10 text-gray-300 hover:text-white border border-white/10 text-xs font-semibold transition-colors">
                        ← Links Úteis
                    </Link>
                    <button
                        type="button"
                        @click="imprimirChaves"
                        class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-crimson hover:bg-crimson-hover text-white text-xs sm:text-sm font-semibold shadow-lg shadow-crimson/20 transition-all cursor-pointer"
                    >
                        <span>🖨️ Imprimir / PDF</span>
                    </button>
                </div>
            </div>
        </header>

        <!-- HERO COMPACTO (Oculto na impressão) -->
        <section class="print:hidden bg-obsidian bg-arch-grid text-white py-9 border-b border-white/10">
            <div class="max-w-[1600px] mx-auto px-4 sm:px-6 lg:px-8 flex flex-col md:flex-row md:items-center justify-between gap-6">
                <div>
                    <span class="text-xs font-bold uppercase tracking-[0.2em] text-stoneGold">Organização de Provas & Estágios</span>
                    <h1 class="font-display font-bold text-2xl sm:text-4xl text-white mt-1">
                        Árvore Visual de Torneio & Repescagens WKF
                    </h1>
                    <p class="text-gray-300 text-sm sm:text-base mt-1.5 max-w-2xl">
                        Eliminatória direta com árvore ligada até à final, repescagem oficial WKF para apuramento dos dois 3.ºs lugares (Bronzes) ou fase de Pool.
                    </p>
                </div>

                <!-- Presets rápidos -->
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-xs text-gray-400 mr-1">Testar árvore:</span>
                    <button
                        v-for="qtd in [4, 6, 8, 12, 16]"
                        :key="qtd"
                        type="button"
                        @click="carregarExemplo(qtd)"
                        class="px-3 py-1.5 rounded-lg bg-slateCard hover:bg-white/15 border border-white/15 text-xs font-display font-bold text-white cursor-pointer"
                    >
                        {{ qtd }} Atletas
                    </button>
                </div>
            </div>
        </section>

        <!-- CONTEÚDO PRINCIPAL -->
        <main class="flex-1 max-w-[1600px] w-full mx-auto px-4 sm:px-6 lg:px-8 py-8 grid grid-cols-1 xl:grid-cols-12 gap-7 items-start">
            <!-- COLUNA ESQUERDA: GESTÃO DE PARTICIPANTES (Oculta na impressão) -->
            <aside class="print:hidden xl:col-span-3 space-y-5">
                <div class="rounded-2xl bg-white border border-gray-200 p-5 shadow-2xs space-y-4">
                    <div>
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-gray-500 mb-1.5">Título da Prova / Categoria</label>
                        <input
                            v-model="nomeTorneio"
                            type="text"
                            class="w-full px-3.5 py-2.5 rounded-xl bg-offwhite border border-gray-200 text-sm font-semibold text-obsidian focus:outline-none focus:border-obsidian"
                        >
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-gray-500 mb-1.5">Formato de Competição</label>
                        <div class="grid grid-cols-2 gap-2">
                            <button
                                type="button"
                                @click="formato = 'bracket'; sortearChaves()"
                                :class="formato === 'bracket' ? 'bg-obsidian text-white border-obsidian' : 'bg-offwhite text-gray-700 border-gray-200'"
                                class="py-2.5 px-3 rounded-xl border text-xs font-display font-bold transition-colors cursor-pointer"
                            >
                                Árvore (Chave)
                            </button>
                            <button
                                type="button"
                                @click="formato = 'pool'; sortearChaves()"
                                :class="formato === 'pool' ? 'bg-obsidian text-white border-obsidian' : 'bg-offwhite text-gray-700 border-gray-200'"
                                class="py-2.5 px-3 rounded-xl border text-xs font-display font-bold transition-colors cursor-pointer"
                            >
                                Pool (Grupos)
                            </button>
                        </div>
                    </div>

                    <div class="space-y-2 pt-1">
                        <label v-if="formato === 'bracket'" class="flex items-center gap-2.5 text-xs font-semibold text-obsidian cursor-pointer">
                            <input
                                v-model="usarRepescagem"
                                @change="recalcularRepescagens()"
                                type="checkbox"
                                class="rounded border-gray-300 text-crimson focus:ring-crimson"
                            >
                            <span>Repescagem WKF (2 Bronzes)</span>
                        </label>

                        <label class="flex items-center gap-2.5 text-xs text-gray-700 cursor-pointer">
                            <input v-model="evitarMesmoPolo" type="checkbox" class="rounded border-gray-300 text-crimson focus:ring-crimson">
                            <span>Separar atletas do mesmo polo na 1.ª ronda</span>
                        </label>
                    </div>
                </div>

                <!-- Adicionar Atletas -->
                <div class="rounded-2xl bg-white border border-gray-200 p-5 shadow-2xs space-y-4">
                    <div class="flex items-center justify-between">
                        <h2 class="font-display font-bold text-base text-obsidian">
                            Atletas ({{ participantes.length }})
                        </h2>
                        <button
                            type="button"
                            @click="mostrarImportacaoMassa = !mostrarImportacaoMassa"
                            class="text-xs font-semibold text-crimson hover:underline cursor-pointer"
                        >
                            {{ mostrarImportacaoMassa ? 'Adicionar 1 a 1' : '+ Colar Lista' }}
                        </button>
                    </div>

                    <form v-if="!mostrarImportacaoMassa" @submit.prevent="adicionarParticipante" class="space-y-2.5">
                        <input
                            v-model="novoNome"
                            type="text"
                            placeholder="Nome do atleta..."
                            class="w-full px-3.5 py-2.5 rounded-xl bg-offwhite border border-gray-200 text-sm text-obsidian focus:outline-none focus:border-obsidian"
                        >
                        <div class="flex gap-2">
                            <input
                                v-model="novoPolo"
                                type="text"
                                placeholder="Polo / Clube"
                                class="flex-1 px-3.5 py-2 rounded-xl bg-offwhite border border-gray-200 text-xs text-obsidian focus:outline-none focus:border-obsidian"
                            >
                            <button
                                type="submit"
                                class="px-4 py-2 rounded-xl bg-obsidian hover:bg-crimson text-white text-xs font-bold transition-colors cursor-pointer"
                            >
                                + Adicionar
                            </button>
                        </div>
                    </form>

                    <div v-else class="space-y-2.5">
                        <textarea
                            v-model="listaEmMassa"
                            rows="5"
                            placeholder="Um atleta por linha:
João Silva - Leiria
Maria Santos - Maceira"
                            class="w-full px-3.5 py-2.5 rounded-xl bg-offwhite border border-gray-200 text-xs text-obsidian focus:outline-none focus:border-obsidian"
                        ></textarea>
                        <button
                            type="button"
                            @click="importarEmMassa"
                            class="w-full py-2.5 rounded-xl bg-obsidian hover:bg-crimson text-white text-xs font-bold transition-colors cursor-pointer"
                        >
                            Importar Atletas
                        </button>
                    </div>

                    <div v-if="participantes.length > 0" class="max-h-64 overflow-y-auto divide-y divide-gray-100 border border-gray-100 rounded-xl">
                        <div
                            v-for="(p, index) in participantes"
                            :key="p.id"
                            class="px-3 py-2 flex items-center justify-between gap-2 text-xs hover:bg-offwhite"
                        >
                            <div class="truncate">
                                <span class="font-bold text-gray-400 mr-1.5">{{ index + 1 }}.</span>
                                <span class="font-semibold text-obsidian">{{ p.nome }}</span>
                                <span class="ml-1.5 px-1.5 py-0.5 rounded bg-gray-100 text-gray-600 text-[10px]">{{ p.polo }}</span>
                            </div>
                            <button
                                type="button"
                                @click="removerParticipante(p.id)"
                                class="text-gray-400 hover:text-crimson font-bold px-1.5 cursor-pointer"
                            >
                                ✕
                            </button>
                        </div>
                    </div>

                    <div class="pt-2 flex gap-2">
                        <button
                            type="button"
                            @click="sortearChaves"
                            class="flex-1 py-3 px-4 rounded-xl bg-crimson hover:bg-crimson-hover text-white font-display font-bold text-sm shadow-lg shadow-crimson/20 transition-all active:scale-[0.98] cursor-pointer"
                        >
                            🎲 Gerar Árvore
                        </button>
                        <button
                            v-if="participantes.length > 0"
                            type="button"
                            @click="limparLista"
                            class="px-3.5 py-3 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-600 text-xs font-bold cursor-pointer"
                        >
                            Limpar
                        </button>
                    </div>
                </div>
            </aside>

            <!-- COLUNA DIREITA: ÁRVORE VISUAL + REPESCAGENS -->
            <section class="xl:col-span-9 print:col-span-12 space-y-6">
                <!-- Cabeçalho Oficial da Folha -->
                <div class="rounded-2xl bg-white border border-gray-200 p-5 sm:p-6 shadow-2xs flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <span class="text-[10px] font-bold uppercase tracking-[0.2em] text-crimson">
                            K'astelo - Karaté Leiria • Quadro Oficial de Competição
                        </span>
                        <h2 class="font-display font-bold text-xl sm:text-2xl text-obsidian mt-0.5">
                            {{ nomeTorneio }}
                        </h2>
                    </div>

                    <div class="flex flex-wrap items-center gap-2.5 text-xs">
                        <span class="px-3 py-1.5 rounded-lg bg-offwhite border border-gray-200 font-semibold text-obsidian">
                            {{ participantes.length }} Atletas
                        </span>
                        <span v-if="formato === 'bracket' && usarRepescagem" class="px-3 py-1.5 rounded-lg bg-amber-50 border border-amber-200 font-bold text-amber-800">
                            Repescagem WKF (2 Bronzes)
                        </span>
                        <span class="px-3 py-1.5 rounded-lg bg-obsidian text-stoneGold font-display font-bold uppercase">
                            {{ formato === 'bracket' ? 'Árvore Eliminatória' : 'Fase de Pool' }}
                        </span>
                    </div>
                </div>

                <!-- ========================================================= -->
                <!-- VISTA A: ÁRVORE VISUAL COM LINHAS DE LIGAÇÃO              -->
                <!-- ========================================================= -->
                <template v-if="formato === 'bracket'">
                    <div v-if="rondasBracket.length > 0" class="rounded-2xl bg-white border border-gray-200 p-5 sm:p-8 shadow-2xs overflow-x-auto">
                        <!-- Cabeçalhos das Rondas -->
                        <div class="flex items-center min-w-max mb-6 pb-3 border-b border-gray-200">
                            <div
                                v-for="(ronda, rIdx) in rondasBracket"
                                :key="`head-${rIdx}`"
                                :class="rIdx < rondasBracket.length - 1 ? 'w-[280px]' : 'w-[240px]'"
                                class="shrink-0 text-center"
                            >
                                <span class="inline-block px-3 py-1 rounded-lg bg-obsidian text-white font-display font-bold text-xs uppercase tracking-wider">
                                    {{ nomeRonda(rondasBracket.length, rIdx) }}
                                </span>
                            </div>
                            <div class="w-[220px] shrink-0 text-center pl-4">
                                <span class="inline-block px-3 py-1 rounded-lg bg-stoneGold text-obsidian font-display font-bold text-xs uppercase tracking-wider">
                                    🏆 Campeão
                                </span>
                            </div>
                        </div>

                        <!-- Corpo da Árvore com Conectores -->
                        <div class="flex items-stretch min-w-max py-2">
                            <div
                                v-for="(pares, rIdx) in paresPorRonda"
                                :key="`col-${rIdx}`"
                                class="flex flex-col justify-around shrink-0"
                            >
                                <div
                                    v-for="(par, pIdx) in pares"
                                    :key="`par-${rIdx}-${pIdx}`"
                                    class="flex items-stretch my-2"
                                >
                                    <!-- Coluna dos 2 cartões do par -->
                                    <div class="w-[232px] flex flex-col justify-around gap-4">
                                        <!-- COMBATE SUPERIOR DO PAR -->
                                        <div class="relative rounded-xl bg-offwhite border-2 border-gray-200/90 shadow-2xs overflow-hidden">
                                            <div class="px-3 py-1 bg-gray-100 border-b border-gray-200 flex items-center justify-between text-[10px] font-bold text-gray-500">
                                                <span>COMBATE #{{ par.top.numero }}</span>
                                                <span v-if="par.top.isBye" class="text-gray-400">BYE</span>
                                            </div>

                                            <!-- AKA -->
                                            <button
                                                type="button"
                                                @click="selecionarVencedorBracket(rIdx, par.top.matchIdx, 'aka')"
                                                :disabled="!par.top.aka || par.top.aka.isBye || par.top.isBye"
                                                :class="par.top.vencedor === 'aka' ? 'bg-emerald-50 font-bold text-obsidian' : 'bg-white hover:bg-red-50/70 text-obsidian'"
                                                class="w-full px-3 py-2 flex items-center justify-between gap-2 text-left border-b border-gray-100 transition-colors cursor-pointer disabled:cursor-default"
                                            >
                                                <div class="flex items-center gap-2 truncate">
                                                    <span class="w-2.5 h-2.5 rounded-full bg-red-600 shrink-0"></span>
                                                    <span class="text-xs truncate">
                                                        {{ par.top.aka ? par.top.aka.nome : 'A aguardar...' }}
                                                    </span>
                                                </div>
                                                <span v-if="par.top.vencedor === 'aka'" class="text-xs font-black text-emerald-600">✓</span>
                                                <span v-else-if="par.top.aka && !par.top.aka.isBye" class="text-[9px] text-gray-400 shrink-0">{{ par.top.aka.polo }}</span>
                                            </button>

                                            <!-- AO -->
                                            <button
                                                type="button"
                                                @click="selecionarVencedorBracket(rIdx, par.top.matchIdx, 'ao')"
                                                :disabled="!par.top.ao || par.top.ao.isBye || par.top.isBye"
                                                :class="[
                                                    par.top.vencedor === 'ao'
                                                        ? 'bg-emerald-50 font-bold text-obsidian'
                                                        : par.top.ao?.isBye
                                                            ? 'bg-gray-50 text-gray-400 italic'
                                                            : 'bg-white hover:bg-blue-50/70 text-obsidian'
                                                ]"
                                                class="w-full px-3 py-2 flex items-center justify-between gap-2 text-left transition-colors cursor-pointer disabled:cursor-default"
                                            >
                                                <div class="flex items-center gap-2 truncate">
                                                    <span :class="par.top.ao?.isBye ? 'bg-gray-300' : 'bg-blue-600'" class="w-2.5 h-2.5 rounded-full shrink-0"></span>
                                                    <span class="text-xs truncate">
                                                        {{ par.top.ao ? par.top.ao.nome : 'A aguardar...' }}
                                                    </span>
                                                </div>
                                                <span v-if="par.top.vencedor === 'ao'" class="text-xs font-black text-emerald-600">✓</span>
                                                <span v-else-if="par.top.ao && !par.top.ao.isBye" class="text-[9px] text-gray-400 shrink-0">{{ par.top.ao.polo }}</span>
                                            </button>
                                        </div>

                                        <!-- COMBATE INFERIOR DO PAR -->
                                        <div v-if="par.bottom" class="relative rounded-xl bg-offwhite border-2 border-gray-200/90 shadow-2xs overflow-hidden">
                                            <div class="px-3 py-1 bg-gray-100 border-b border-gray-200 flex items-center justify-between text-[10px] font-bold text-gray-500">
                                                <span>COMBATE #{{ par.bottom.numero }}</span>
                                                <span v-if="par.bottom.isBye" class="text-gray-400">BYE</span>
                                            </div>

                                            <!-- AKA -->
                                            <button
                                                type="button"
                                                @click="selecionarVencedorBracket(rIdx, par.bottom.matchIdx, 'aka')"
                                                :disabled="!par.bottom.aka || par.bottom.aka.isBye || par.bottom.isBye"
                                                :class="par.bottom.vencedor === 'aka' ? 'bg-emerald-50 font-bold text-obsidian' : 'bg-white hover:bg-red-50/70 text-obsidian'"
                                                class="w-full px-3 py-2 flex items-center justify-between gap-2 text-left border-b border-gray-100 transition-colors cursor-pointer disabled:cursor-default"
                                            >
                                                <div class="flex items-center gap-2 truncate">
                                                    <span class="w-2.5 h-2.5 rounded-full bg-red-600 shrink-0"></span>
                                                    <span class="text-xs truncate">
                                                        {{ par.bottom.aka ? par.bottom.aka.nome : 'A aguardar...' }}
                                                    </span>
                                                </div>
                                                <span v-if="par.bottom.vencedor === 'aka'" class="text-xs font-black text-emerald-600">✓</span>
                                                <span v-else-if="par.bottom.aka && !par.bottom.aka.isBye" class="text-[9px] text-gray-400 shrink-0">{{ par.bottom.aka.polo }}</span>
                                            </button>

                                            <!-- AO -->
                                            <button
                                                type="button"
                                                @click="selecionarVencedorBracket(rIdx, par.bottom.matchIdx, 'ao')"
                                                :disabled="!par.bottom.ao || par.bottom.ao.isBye || par.bottom.isBye"
                                                :class="[
                                                    par.bottom.vencedor === 'ao'
                                                        ? 'bg-emerald-50 font-bold text-obsidian'
                                                        : par.bottom.ao?.isBye
                                                            ? 'bg-gray-50 text-gray-400 italic'
                                                            : 'bg-white hover:bg-blue-50/70 text-obsidian'
                                                ]"
                                                class="w-full px-3 py-2 flex items-center justify-between gap-2 text-left transition-colors cursor-pointer disabled:cursor-default"
                                            >
                                                <div class="flex items-center gap-2 truncate">
                                                    <span :class="par.bottom.ao?.isBye ? 'bg-gray-300' : 'bg-blue-600'" class="w-2.5 h-2.5 rounded-full shrink-0"></span>
                                                    <span class="text-xs truncate">
                                                        {{ par.bottom.ao ? par.bottom.ao.nome : 'A aguardar...' }}
                                                    </span>
                                                </div>
                                                <span v-if="par.bottom.vencedor === 'ao'" class="text-xs font-black text-emerald-600">✓</span>
                                                <span v-else-if="par.bottom.ao && !par.bottom.ao.isBye" class="text-[9px] text-gray-400 shrink-0">{{ par.bottom.ao.polo }}</span>
                                            </button>
                                        </div>
                                    </div>

                                    <!-- CONECTOR VISUAL EM FORQUILHA PARA A RONDA SEGUINTE -->
                                    <div v-if="par.bottom" class="w-12 flex items-center shrink-0">
                                        <div class="w-6 h-1/2 border-t-2 border-b-2 border-r-2 border-gray-300 rounded-r-lg"></div>
                                        <div class="w-6 border-t-2 border-gray-300"></div>
                                    </div>

                                    <!-- CONECTOR SIMPLES DA FINAL PARA O CAMPEÃO -->
                                    <div v-else class="w-10 flex items-center shrink-0">
                                        <div class="w-full border-t-2 border-stoneGold"></div>
                                    </div>
                                </div>
                            </div>

                            <!-- CARTÃO DO CAMPEÃO -->
                            <div class="flex flex-col justify-center shrink-0 pl-1">
                                <div
                                    :class="podioBracket ? 'bg-obsidian text-white border-stoneGold shadow-xl' : 'bg-offwhite text-gray-400 border-dashed border-gray-300'"
                                    class="w-[210px] rounded-2xl border-2 p-4 text-center transition-all"
                                >
                                    <div class="text-2xl mb-1">🥇</div>
                                    <span class="block text-[10px] font-bold uppercase tracking-[0.2em] text-stoneGold">
                                        1.º Lugar • Campeão
                                    </span>
                                    <p class="font-display font-bold text-base mt-1 truncate">
                                        {{ podioBracket ? podioBracket.primeiro.nome : 'Vencedor da Final' }}
                                    </p>
                                    <p v-if="podioBracket" class="text-xs text-gray-300 mt-0.5">
                                        {{ podioBracket.primeiro.polo }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ===================================================== -->
                    <!-- SECÇÃO DE REPESCAGENS OFICIAIS WKF (2 BRONZES)        -->
                    <!-- ===================================================== -->
                    <div v-if="usarRepescagem && rondasBracket.length >= 2" class="rounded-2xl bg-white border border-gray-200 p-5 sm:p-6 shadow-2xs space-y-5">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 pb-3">
                            <div>
                                <span class="text-[10px] font-bold uppercase tracking-[0.2em] text-amber-700">Sistema Oficial WKF</span>
                                <h3 class="font-display font-bold text-lg text-obsidian">
                                    Quadros de Repescagem (Disputa dos 3.ºs Lugares)
                                </h3>
                            </div>
                            <span class="text-xs text-gray-500">
                                Preenchidos automaticamente pelos atletas derrotados pelos dois finalistas
                            </span>
                        </div>

                        <div v-if="repescagemA.length === 0 && repescagemB.length === 0" class="p-6 rounded-xl bg-offwhite border border-dashed border-gray-300 text-center text-xs sm:text-sm text-gray-500">
                            Avance os combates da árvore principal até às <strong>Meias-Finais</strong> para apurar os dois finalistas e gerar automaticamente os combates de repescagem.
                        </div>

                        <div v-else class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                            <!-- REPESCAGEM LADO A (1.º BRONZE) -->
                            <div class="rounded-xl bg-offwhite/70 border border-gray-200 p-4 space-y-3">
                                <div class="flex items-center justify-between">
                                    <span class="px-2.5 py-1 rounded-lg bg-red-600/10 text-red-700 font-display font-bold text-xs uppercase">
                                        Repescagem A • 1.º Bronze
                                    </span>
                                    <span class="text-[11px] text-gray-500">Derrotados pelo Finalista Superior</span>
                                </div>

                                <div v-if="repescagemA.length === 0" class="p-4 rounded-lg bg-white border border-dashed border-gray-200 text-xs text-gray-400 text-center">
                                    A aguardar definição do Finalista Superior...
                                </div>

                                <div v-else class="space-y-3">
                                    <div
                                        v-for="(comb, idx) in repescagemA"
                                        :key="comb.id"
                                        class="rounded-xl bg-white border border-gray-200 overflow-hidden shadow-2xs"
                                    >
                                        <div class="px-3 py-1 bg-amber-50 border-b border-amber-100 flex items-center justify-between text-[10px] font-bold text-amber-800">
                                            <span>{{ comb.titulo }}</span>
                                            <span>🥉</span>
                                        </div>

                                        <!-- Slot AKA -->
                                        <button
                                            type="button"
                                            @click="selecionarVencedorRepescagem('A', idx, 'aka')"
                                            :disabled="comb.isDireto || !comb.aka || !comb.ao"
                                            :class="comb.vencedor === 'aka' ? 'bg-emerald-50 font-bold' : 'hover:bg-red-50/60'"
                                            class="w-full px-3.5 py-2.5 flex items-center justify-between gap-2 text-left border-b border-gray-100 transition-colors cursor-pointer disabled:cursor-default"
                                        >
                                            <div class="flex items-center gap-2 truncate">
                                                <span class="w-2.5 h-2.5 rounded-full bg-red-600 shrink-0"></span>
                                                <span class="text-xs text-obsidian truncate">
                                                    {{ comb.aka ? comb.aka.nome : 'A aguardar combate anterior...' }}
                                                </span>
                                            </div>
                                            <span v-if="comb.vencedor === 'aka'" class="text-xs font-black text-emerald-600">✓ Bronze</span>
                                            <span v-else class="text-[10px] text-gray-400 shrink-0">{{ comb.origemAka }}</span>
                                        </button>

                                        <!-- Slot AO -->
                                        <button
                                            v-if="!comb.isDireto"
                                            type="button"
                                            @click="selecionarVencedorRepescagem('A', idx, 'ao')"
                                            :disabled="!comb.aka || !comb.ao"
                                            :class="comb.vencedor === 'ao' ? 'bg-emerald-50 font-bold' : 'hover:bg-blue-50/60'"
                                            class="w-full px-3.5 py-2.5 flex items-center justify-between gap-2 text-left transition-colors cursor-pointer disabled:cursor-default"
                                        >
                                            <div class="flex items-center gap-2 truncate">
                                                <span class="w-2.5 h-2.5 rounded-full bg-blue-600 shrink-0"></span>
                                                <span class="text-xs text-obsidian truncate">
                                                    {{ comb.ao ? comb.ao.nome : '—' }}
                                                </span>
                                            </div>
                                            <span v-if="comb.vencedor === 'ao'" class="text-xs font-black text-emerald-600">✓ Bronze</span>
                                            <span v-else class="text-[10px] text-gray-400 shrink-0">{{ comb.origemAo }}</span>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <!-- REPESCAGEM LADO B (2.º BRONZE) -->
                            <div class="rounded-xl bg-offwhite/70 border border-gray-200 p-4 space-y-3">
                                <div class="flex items-center justify-between">
                                    <span class="px-2.5 py-1 rounded-lg bg-blue-600/10 text-blue-700 font-display font-bold text-xs uppercase">
                                        Repescagem B • 2.º Bronze
                                    </span>
                                    <span class="text-[11px] text-gray-500">Derrotados pelo Finalista Inferior</span>
                                </div>

                                <div v-if="repescagemB.length === 0" class="p-4 rounded-lg bg-white border border-dashed border-gray-200 text-xs text-gray-400 text-center">
                                    A aguardar definição do Finalista Inferior...
                                </div>

                                <div v-else class="space-y-3">
                                    <div
                                        v-for="(comb, idx) in repescagemB"
                                        :key="comb.id"
                                        class="rounded-xl bg-white border border-gray-200 overflow-hidden shadow-2xs"
                                    >
                                        <div class="px-3 py-1 bg-amber-50 border-b border-amber-100 flex items-center justify-between text-[10px] font-bold text-amber-800">
                                            <span>{{ comb.titulo }}</span>
                                            <span>🥉</span>
                                        </div>

                                        <!-- Slot AKA -->
                                        <button
                                            type="button"
                                            @click="selecionarVencedorRepescagem('B', idx, 'aka')"
                                            :disabled="comb.isDireto || !comb.aka || !comb.ao"
                                            :class="comb.vencedor === 'aka' ? 'bg-emerald-50 font-bold' : 'hover:bg-red-50/60'"
                                            class="w-full px-3.5 py-2.5 flex items-center justify-between gap-2 text-left border-b border-gray-100 transition-colors cursor-pointer disabled:cursor-default"
                                        >
                                            <div class="flex items-center gap-2 truncate">
                                                <span class="w-2.5 h-2.5 rounded-full bg-red-600 shrink-0"></span>
                                                <span class="text-xs text-obsidian truncate">
                                                    {{ comb.aka ? comb.aka.nome : 'A aguardar combate anterior...' }}
                                                </span>
                                            </div>
                                            <span v-if="comb.vencedor === 'aka'" class="text-xs font-black text-emerald-600">✓ Bronze</span>
                                            <span v-else class="text-[10px] text-gray-400 shrink-0">{{ comb.origemAka }}</span>
                                        </button>

                                        <!-- Slot AO -->
                                        <button
                                            v-if="!comb.isDireto"
                                            type="button"
                                            @click="selecionarVencedorRepescagem('B', idx, 'ao')"
                                            :disabled="!comb.aka || !comb.ao"
                                            :class="comb.vencedor === 'ao' ? 'bg-emerald-50 font-bold' : 'hover:bg-blue-50/60'"
                                            class="w-full px-3.5 py-2.5 flex items-center justify-between gap-2 text-left transition-colors cursor-pointer disabled:cursor-default"
                                        >
                                            <div class="flex items-center gap-2 truncate">
                                                <span class="w-2.5 h-2.5 rounded-full bg-blue-600 shrink-0"></span>
                                                <span class="text-xs text-obsidian truncate">
                                                    {{ comb.ao ? comb.ao.nome : '—' }}
                                                </span>
                                            </div>
                                            <span v-if="comb.vencedor === 'ao'" class="text-xs font-black text-emerald-600">✓ Bronze</span>
                                            <span v-else class="text-[10px] text-gray-400 shrink-0">{{ comb.origemAo }}</span>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Resumo do Pódio quando terminado -->
                    <div v-if="podioBracket" class="rounded-2xl bg-obsidian text-white p-6 border border-stoneGold/40 shadow-xl">
                        <span class="text-[11px] font-bold uppercase tracking-[0.2em] text-stoneGold">Pódio Oficial</span>
                        <div class="mt-4 grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <div class="p-4 rounded-xl bg-yellow-500/15 border border-yellow-400/40">
                                <span class="text-xs font-bold text-yellow-400">🥇 1.º Lugar (Ouro)</span>
                                <p class="font-display font-bold text-lg text-white mt-1">{{ podioBracket.primeiro.nome }}</p>
                                <p class="text-xs text-gray-300">{{ podioBracket.primeiro.polo }}</p>
                            </div>
                            <div class="p-4 rounded-xl bg-white/5 border border-white/15">
                                <span class="text-xs font-bold text-gray-300">🥈 2.º Lugar (Prata)</span>
                                <p class="font-display font-bold text-lg text-white mt-1">{{ podioBracket.segundo.nome }}</p>
                                <p class="text-xs text-gray-400">{{ podioBracket.segundo.polo }}</p>
                            </div>
                            <div class="p-4 rounded-xl bg-amber-700/15 border border-amber-600/30">
                                <span class="text-xs font-bold text-amber-400">🥉 3.º Lugar (Bronze)</span>
                                <div v-if="podioBracket.terceiros.length > 0" class="mt-1 space-y-1">
                                    <p v-for="t in podioBracket.terceiros" :key="t.id" class="font-display font-bold text-sm text-white">
                                        {{ t.nome }} <span class="text-xs font-normal text-gray-400">({{ t.polo }})</span>
                                    </p>
                                </div>
                                <p v-else class="text-xs text-gray-400 mt-1">A aguardar decisão das repescagens...</p>
                            </div>
                        </div>
                    </div>

                    <p class="print:hidden text-xs text-gray-500">
                        💡 <strong>Como operar:</strong> Clique no atleta vencedor em cada combate; as linhas da árvore avançam automaticamente o atleta até à Final e preenchem os quadros de repescagem WKF.
                    </p>
                </template>

                <!-- ========================================================= -->
                <!-- VISTA B: FASE DE POOL (TODOS CONTRA TODOS)                -->
                <!-- ========================================================= -->
                <template v-else>
                    <div class="rounded-2xl bg-white border border-gray-200 overflow-hidden shadow-2xs">
                        <div class="px-5 py-3.5 bg-obsidian text-white flex items-center justify-between">
                            <h3 class="font-display font-bold text-sm uppercase tracking-wider">Classificação da Pool</h3>
                            <span class="text-[11px] text-stoneGold">Vitória: 3 pts • Empate: 1 pt</span>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-xs sm:text-sm">
                                <thead class="bg-offwhite text-gray-500 uppercase text-[11px] font-bold border-b border-gray-200">
                                    <tr>
                                        <th class="px-4 py-3">#</th>
                                        <th class="px-4 py-3">Atleta</th>
                                        <th class="px-4 py-3">Polo</th>
                                        <th class="px-3 py-3 text-center">J</th>
                                        <th class="px-3 py-3 text-center">V</th>
                                        <th class="px-3 py-3 text-center">E</th>
                                        <th class="px-3 py-3 text-center">D</th>
                                        <th class="px-4 py-3 text-right">Pts</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    <tr v-for="(row, idx) in classificacaoPool" :key="row.id" :class="idx === 0 && row.pontos > 0 ? 'bg-yellow-50/50' : ''">
                                        <td class="px-4 py-3 font-display font-bold">
                                            {{ idx === 0 ? '🥇' : idx === 1 ? '🥈' : idx === 2 ? '🥉' : `${idx + 1}º` }}
                                        </td>
                                        <td class="px-4 py-3 font-bold text-obsidian">{{ row.nome }}</td>
                                        <td class="px-4 py-3 text-gray-500">{{ row.polo }}</td>
                                        <td class="px-3 py-3 text-center">{{ row.jogos }}</td>
                                        <td class="px-3 py-3 text-center text-emerald-600 font-semibold">{{ row.vitorias }}</td>
                                        <td class="px-3 py-3 text-center text-gray-500">{{ row.empates }}</td>
                                        <td class="px-3 py-3 text-center text-red-500">{{ row.derrotas }}</td>
                                        <td class="px-4 py-3 text-right font-display font-bold text-obsidian">{{ row.pontos }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="space-y-3">
                        <h3 class="font-display font-bold text-base text-obsidian">Ordem de Combates ({{ jogosPool.length }})</h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                            <div
                                v-for="(jogo, idx) in jogosPool"
                                :key="jogo.id"
                                class="rounded-xl bg-white border border-gray-200 p-4 shadow-2xs space-y-3"
                            >
                                <div class="flex items-center justify-between text-[11px] font-bold text-gray-400">
                                    <span>COMBATE #{{ idx + 1 }}</span>
                                    <span v-if="jogo.resultado" class="text-emerald-600 uppercase">Concluído</span>
                                </div>

                                <div class="flex items-center justify-between gap-2 text-sm">
                                    <div class="flex items-center gap-2 truncate">
                                        <span class="w-2.5 h-2.5 rounded-full bg-red-600 shrink-0"></span>
                                        <span class="font-bold text-obsidian truncate">{{ jogo.aka.nome }}</span>
                                    </div>
                                    <span class="text-xs font-bold text-gray-400">VS</span>
                                    <div class="flex items-center gap-2 truncate">
                                        <span class="font-bold text-obsidian truncate">{{ jogo.ao.nome }}</span>
                                        <span class="w-2.5 h-2.5 rounded-full bg-blue-600 shrink-0"></span>
                                    </div>
                                </div>

                                <div class="print:hidden grid grid-cols-3 gap-1.5 pt-1">
                                    <button
                                        type="button"
                                        @click="jogo.resultado = jogo.resultado === 'aka' ? null : 'aka'"
                                        :class="jogo.resultado === 'aka' ? 'bg-red-600 text-white' : 'bg-offwhite hover:bg-red-50 text-gray-700'"
                                        class="py-1.5 rounded-lg text-[11px] font-bold transition-colors cursor-pointer"
                                    >
                                        Vence AKA
                                    </button>
                                    <button
                                        type="button"
                                        @click="jogo.resultado = jogo.resultado === 'empate' ? null : 'empate'"
                                        :class="jogo.resultado === 'empate' ? 'bg-obsidian text-white' : 'bg-offwhite hover:bg-gray-200 text-gray-700'"
                                        class="py-1.5 rounded-lg text-[11px] font-bold transition-colors cursor-pointer"
                                    >
                                        Empate
                                    </button>
                                    <button
                                        type="button"
                                        @click="jogo.resultado = jogo.resultado === 'ao' ? null : 'ao'"
                                        :class="jogo.resultado === 'ao' ? 'bg-blue-600 text-white' : 'bg-offwhite hover:bg-blue-50 text-gray-700'"
                                        class="py-1.5 rounded-lg text-[11px] font-bold transition-colors cursor-pointer"
                                    >
                                        Vence AO
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </template>
            </section>
        </main>
    </div>
</template>
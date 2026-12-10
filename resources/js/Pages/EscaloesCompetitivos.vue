<script setup>
import { ref, computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import logoKastelo from '../../images/logo_kastelo_bg_black.png';

// =========================================================================
// 1. DADOS INTRODUZIDOS PELO UTILIZADOR (ÉPOCA 2026/2027 FNK-P)
// =========================================================================
const provaSelecionada = ref('cn'); // 'cn' (Campeonato Nacional) | 'taca' (Taça de Portugal) | 'clubes' (Camp. Nacional de Clubes)
const dataNascimento = ref('2012-05-15');
const pesoAtual = ref(47.5);
const genero = ref('M'); // 'M' | 'F'

const provasOficiais = [
    {
        id: 'cn',
        nome: 'Campeonato Nacional 2026/2027',
        subtitulo: 'Inf/Ini/Juv: 15/05/2027 • Cad/Jun/Sub21: 05/02/2027 • Sen: 24/03/2027',
    },
    {
        id: 'taca',
        nome: 'Taça de Portugal 2027',
        subtitulo: 'Cad/Jun/Sub21: 10/04/2027 • Seniores: 29/05/2027',
    },
    {
        id: 'clubes',
        nome: 'Campeonato Nacional de Clubes 2027',
        subtitulo: 'Data de referência única: 24/04/2027',
    },
];

// =========================================================================
// 2. CÁLCULO DA IDADE REAL ATUAL
// =========================================================================
const idadeRealHoje = computed(() => {
    if (!dataNascimento.value) return null;
    const hoje = new Date();
    const nasc = new Date(`${dataNascimento.value}T00:00:00`);
    if (Number.isNaN(nasc.getTime())) return null;

    let idade = hoje.getFullYear() - nasc.getFullYear();
    const mesDiff = hoje.getMonth() - nasc.getMonth();
    if (mesDiff < 0 || (mesDiff === 0 && hoje.getDate() < nasc.getDate())) {
        idade--;
    }
    return Math.max(0, idade);
});

// =========================================================================
// 3. MAPA OFICIAL DE IDADES FNK-P (ÉPOCA 2026/2027) + PESOS ARTIGO 8.º
// =========================================================================
const escaloesConfig = computed(() => {
    if (provaSelecionada.value === 'taca') {
        return [
            {
                id: 'cadete',
                nome: 'Cadete',
                inicio: '2011-04-11',
                fim: '2013-04-10',
                intervaloTexto: '11/04/2011 a 10/04/2013',
                eventoRef: 'Taça de Portugal (10/04/2027)',
                tempoKumite: '2:00 min (efetivos)',
                contactoFace: 'Permitido toque ligeiro controlado ("Skin Touch") conforme regra WKF',
                limitesM: [52, 57, 63, 70],
                limitesF: [47, 54, 61],
                pesosTextoM: '-52 kg, -57 kg, -63 kg, -70 kg, +70 kg',
                pesosTextoF: '-47 kg, -54 kg, -61 kg, +61 kg',
                protecoes: 'Equipamento completo homologado WKF (luvas, caneleiras/pés, bucal, colete interior, peito F, coquilha M). Sem capacete.',
                corBadge: 'bg-orange-100 text-orange-900 border-orange-200',
            },
            {
                id: 'junior',
                nome: 'Júnior',
                inicio: '2009-04-11',
                fim: '2011-04-10',
                intervaloTexto: '11/04/2009 a 10/04/2011',
                eventoRef: 'Taça de Portugal (10/04/2027)',
                tempoKumite: '2:00 min (efetivos)',
                contactoFace: 'Controlo oficial WKF ("Skin Touch" à face; contacto controlado ao tronco)',
                limitesM: [55, 61, 68, 76],
                limitesF: [48, 53, 59, 66],
                pesosTextoM: '-55 kg, -61 kg, -68 kg, -76 kg, +76 kg',
                pesosTextoF: '-48 kg, -53 kg, -59 kg, -66 kg, +66 kg',
                protecoes: 'Equipamento completo homologado WKF.',
                corBadge: 'bg-red-100 text-red-900 border-red-200',
            },
            {
                id: 'sub21',
                nome: 'Sub-21',
                inicio: '2006-04-11',
                fim: '2009-04-10',
                intervaloTexto: '11/04/2006 a 10/04/2009',
                eventoRef: 'Taça de Portugal (10/04/2027)',
                tempoKumite: '3:00 min (efetivos)',
                contactoFace: 'Regras Seniores WKF ("Skin Touch" controlado à face)',
                limitesM: [60, 67, 75, 84],
                limitesF: [50, 55, 61, 68],
                pesosTextoM: '-60 kg, -67 kg, -75 kg, -84 kg, +84 kg',
                pesosTextoF: '-50 kg, -55 kg, -61 kg, -68 kg, +68 kg',
                protecoes: 'Equipamento completo homologado WKF.',
                corBadge: 'bg-purple-100 text-purple-900 border-purple-200',
            },
            {
                id: 'senior',
                nome: 'Sénior',
                inicio: '1900-01-01',
                fim: '2009-05-28', // Kumite: antes de 29/05/2009 | Kata: antes de 29/05/2011
                intervaloTexto: 'Kumite: antes de 29/05/2009 • Kata: antes de 29/05/2011',
                eventoRef: 'Taça de Portugal (29/05/2027)',
                tempoKumite: '3:00 min (efetivos)',
                contactoFace: 'Regras Seniores WKF ("Skin Touch" controlado à face)',
                limitesM: [60, 67, 75, 84],
                limitesF: [50, 55, 61, 68],
                pesosTextoM: '-60 kg, -67 kg, -75 kg, -84 kg, +84 kg',
                pesosTextoF: '-50 kg, -55 kg, -61 kg, -68 kg, +68 kg',
                protecoes: 'Equipamento completo homologado WKF.',
                corBadge: 'bg-obsidian text-stoneGold border-obsidian',
            },
        ];
    }

    if (provaSelecionada.value === 'clubes') {
        return [
            {
                id: 'iniciado',
                nome: 'Iniciado',
                inicio: '2015-04-25',
                fim: '2017-04-24',
                intervaloTexto: '25/04/2015 a 24/04/2017',
                eventoRef: 'Camp. Nacional de Clubes (24/04/2027)',
                tempoKumite: '1:30 min',
                contactoFace: 'Proibido contacto à face (Jodan)',
                limitesM: [30, 37, 44, 54],
                limitesF: [30, 37, 44, 54],
                pesosTextoM: '-30 kg, -37 kg, -44 kg, -54 kg, +54 kg',
                pesosTextoF: '-30 kg, -37 kg, -44 kg, -54 kg, +54 kg',
                protecoes: 'Luvas, caneleiras/pés (Aka/Ao), protetor bucal, colete exterior e capacete WKF.',
                corBadge: 'bg-teal-100 text-teal-800 border-teal-200',
            },
            {
                id: 'juvenil',
                nome: 'Juvenil',
                inicio: '2013-04-25',
                fim: '2015-04-24',
                intervaloTexto: '25/04/2013 a 24/04/2015',
                eventoRef: 'Camp. Nacional de Clubes (24/04/2027)',
                tempoKumite: '1:30 min (efetivos)',
                contactoFace: 'Proibido contacto à face (Jodan)',
                limitesM: [40, 45, 50, 55, 60],
                limitesF: [40, 45, 50, 55],
                pesosTextoM: '-40 kg, -45 kg, -50 kg, -55 kg, -60 kg, +60 kg',
                pesosTextoF: '-40 kg, -45 kg, -50 kg, -55 kg, +55 kg',
                protecoes: 'Luvas, caneleiras/pés, bucal, coquilha/peito, colete exterior e capacete WKF.',
                corBadge: 'bg-amber-100 text-amber-900 border-amber-200',
            },
            {
                id: 'cadete',
                nome: 'Cadete',
                inicio: '2011-04-25',
                fim: '2013-04-24',
                intervaloTexto: '25/04/2011 a 24/04/2013',
                eventoRef: 'Camp. Nacional de Clubes (24/04/2027)',
                tempoKumite: '2:00 min (efetivos)',
                contactoFace: 'Permitido toque ligeiro controlado ("Skin Touch") conforme regra WKF',
                limitesM: [52, 57, 63, 70],
                limitesF: [47, 54, 61],
                pesosTextoM: '-52 kg, -57 kg, -63 kg, -70 kg, +70 kg',
                pesosTextoF: '-47 kg, -54 kg, -61 kg, +61 kg',
                protecoes: 'Equipamento completo homologado WKF. Sem capacete.',
                corBadge: 'bg-orange-100 text-orange-900 border-orange-200',
            },
            {
                id: 'junior',
                nome: 'Júnior',
                inicio: '2009-04-25',
                fim: '2011-04-24',
                intervaloTexto: '25/04/2009 a 24/04/2011',
                eventoRef: 'Camp. Nacional de Clubes (24/04/2027)',
                tempoKumite: '2:00 min (efetivos)',
                contactoFace: 'Controlo oficial WKF ("Skin Touch" à face)',
                limitesM: [55, 61, 68, 76],
                limitesF: [48, 53, 59, 66],
                pesosTextoM: '-55 kg, -61 kg, -68 kg, -76 kg, +76 kg',
                pesosTextoF: '-48 kg, -53 kg, -59 kg, -66 kg, +66 kg',
                protecoes: 'Equipamento completo homologado WKF.',
                corBadge: 'bg-red-100 text-red-900 border-red-200',
            },
            {
                id: 'senior',
                nome: 'Sénior',
                inicio: '1900-01-01',
                fim: '2009-04-23', // Kumite: antes de 24/04/2009 | Kata: antes de 24/04/2011
                intervaloTexto: 'Kumite: antes de 24/04/2009 • Kata: antes de 24/04/2011',
                eventoRef: 'Camp. Nacional de Clubes (24/04/2027)',
                tempoKumite: '3:00 min (efetivos)',
                contactoFace: 'Regras Seniores WKF ("Skin Touch" controlado à face)',
                limitesM: [60, 67, 75, 84],
                limitesF: [50, 55, 61, 68],
                pesosTextoM: '-60 kg, -67 kg, -75 kg, -84 kg, +84 kg',
                pesosTextoF: '-50 kg, -55 kg, -61 kg, -68 kg, +68 kg',
                protecoes: 'Equipamento completo homologado WKF.',
                corBadge: 'bg-obsidian text-stoneGold border-obsidian',
            },
        ];
    }

    // Default: Campeonato Nacional 2026/2027 (Tabela Principal do PDF FNK-P)
    return [
        {
            id: 'infantil',
            nome: 'Infantil',
            inicio: '2017-05-17',
            fim: '2022-12-31',
            intervaloTexto: 'Nascidos após 16/05/2017',
            eventoRef: 'Campeonato Nacional (15/05/2027)',
            tempoKumite: '1:30 min',
            contactoFace: 'Proibido contacto à face (Jodan)',
            limitesM: [],
            limitesF: [],
            pesosTextoM: 'Por altura / escalão etário (circular da prova)',
            pesosTextoF: 'Por altura / escalão etário (circular da prova)',
            protecoes: 'Luvas, caneleiras/pés (Aka/Ao), protetor bucal, colete exterior e capacete homologado.',
            corBadge: 'bg-emerald-100 text-emerald-800 border-emerald-200',
        },
        {
            id: 'iniciado',
            nome: 'Iniciado',
            inicio: '2015-05-16',
            fim: '2017-05-15',
            intervaloTexto: '16/05/2015 a 15/05/2017',
            eventoRef: 'Campeonato Nacional (15/05/2027)',
            tempoKumite: '1:30 min',
            contactoFace: 'Proibido contacto à face (Jodan)',
            limitesM: [30, 37, 44, 54],
            limitesF: [30, 37, 44, 54],
            pesosTextoM: '-30 kg, -37 kg, -44 kg, -54 kg, +54 kg',
            pesosTextoF: '-30 kg, -37 kg, -44 kg, -54 kg, +54 kg',
            protecoes: 'Luvas, caneleiras/pés (Aka/Ao), protetor bucal, colete exterior e capacete WKF obrigatório.',
            corBadge: 'bg-teal-100 text-teal-800 border-teal-200',
        },
        {
            id: 'juvenil',
            nome: 'Juvenil',
            inicio: '2013-02-06',
            fim: '2015-05-15',
            intervaloTexto: '06/02/2013 a 15/05/2015',
            eventoRef: 'Campeonato Nacional (15/05/2027)',
            tempoKumite: '1:30 min (efetivos)',
            contactoFace: 'Proibido contacto à face (Jodan) — penalização imediata por toque',
            limitesM: [40, 45, 50, 55, 60],
            limitesF: [40, 45, 50, 55],
            pesosTextoM: '-40 kg, -45 kg, -50 kg, -55 kg, -60 kg, +60 kg',
            pesosTextoF: '-40 kg, -45 kg, -50 kg, -55 kg, +55 kg',
            protecoes: 'Luvas, caneleiras/pés, bucal, coquilha (M), protetor de peito (F), colete exterior e capacete WKF obrigatórios.',
            corBadge: 'bg-amber-100 text-amber-900 border-amber-200',
        },
        {
            id: 'cadete',
            nome: 'Cadete',
            inicio: '2011-02-06',
            fim: '2013-02-05',
            intervaloTexto: '06/02/2011 a 05/02/2013',
            eventoRef: '54.º Camp. Europa (05/02/2027)',
            tempoKumite: '2:00 min (efetivos)',
            contactoFace: 'Permitido toque ligeiro controlado ("Skin Touch") em técnicas de perna e punho conforme regra WKF',
            limitesM: [52, 57, 63, 70],
            limitesF: [47, 54, 61],
            pesosTextoM: '-52 kg, -57 kg, -63 kg, -70 kg, +70 kg',
            pesosTextoF: '-47 kg, -54 kg, -61 kg, +61 kg',
            protecoes: 'Equipamento completo homologado WKF (luvas, caneleiras/pés, bucal, colete interior, peito F, coquilha M). Sem capacete.',
            corBadge: 'bg-orange-100 text-orange-900 border-orange-200',
        },
        {
            id: 'junior',
            nome: 'Júnior',
            inicio: '2009-02-06',
            fim: '2011-02-05',
            intervaloTexto: '06/02/2009 a 05/02/2011',
            eventoRef: '54.º Camp. Europa (05/02/2027)',
            tempoKumite: '2:00 min (efetivos)',
            contactoFace: 'Controlo oficial WKF ("Skin Touch" à face; contacto controlado ao tronco)',
            limitesM: [55, 61, 68, 76],
            limitesF: [48, 53, 59, 66],
            pesosTextoM: '-55 kg, -61 kg, -68 kg, -76 kg, +76 kg',
            pesosTextoF: '-48 kg, -53 kg, -59 kg, -66 kg, +66 kg',
            protecoes: 'Equipamento completo homologado WKF.',
            corBadge: 'bg-red-100 text-red-900 border-red-200',
        },
        {
            id: 'sub21',
            nome: 'Sub-21',
            inicio: '2006-02-06',
            fim: '2009-02-05',
            intervaloTexto: '06/02/2006 a 05/02/2009',
            eventoRef: '54.º Camp. Europa (05/02/2027)',
            tempoKumite: '3:00 min (efetivos)',
            contactoFace: 'Regras Seniores WKF ("Skin Touch" controlado à face)',
            limitesM: [60, 67, 75, 84],
            limitesF: [50, 55, 61, 68],
            pesosTextoM: '-60 kg, -67 kg, -75 kg, -84 kg, +84 kg',
            pesosTextoF: '-50 kg, -55 kg, -61 kg, -68 kg, +68 kg',
            protecoes: 'Equipamento completo homologado WKF.',
            corBadge: 'bg-purple-100 text-purple-900 border-purple-200',
        },
        {
            id: 'senior',
            nome: 'Sénior',
            inicio: '1900-01-01',
            fim: '2009-02-05', // Kumite: antes de 06/02/2009 | Kata: antes de 06/02/2011
            intervaloTexto: 'Kumite: antes de 06/02/2009 • Kata: antes de 06/02/2011',
            eventoRef: '61.º Camp. Europa Seniores (24/03/2027)',
            tempoKumite: '3:00 min (efetivos)',
            contactoFace: 'Regras Seniores WKF ("Skin Touch" controlado à face)',
            limitesM: [60, 67, 75, 84],
            limitesF: [50, 55, 61, 68],
            pesosTextoM: '-60 kg, -67 kg, -75 kg, -84 kg, +84 kg',
            pesosTextoF: '-50 kg, -55 kg, -61 kg, -68 kg, +68 kg',
            protecoes: 'Equipamento completo homologado WKF.',
            corBadge: 'bg-obsidian text-stoneGold border-obsidian',
        },
    ];
});

// =========================================================================
// 4. DETERMINAÇÃO EXATA DO ESCALÃO DE KATA E DE KUMITE POR DATA DE NASCIMENTO
// =========================================================================
const resultadoEnquadramento = computed(() => {
    const dt = dataNascimento.value;
    if (!dt) return null;

    const lista = escaloesConfig.value;

    // Para Sub-21 vs Sénior (nascidos entre 06/02/2006 e 05/02/2009), o escalão específico é Sub-21 e também elegível para Sénior
    let escalaoKumite = lista.find((e) => dt >= e.inicio && dt <= e.fim);

    if (!escalaoKumite) {
        if (provaSelecionada.value === 'taca' && dt > '2013-04-10') {
            return {
                escalaoPrincipal: {
                    id: 'nao-aplicavel',
                    nome: 'Não aplicável nesta prova',
                    intervaloTexto: 'A Taça de Portugal é disputada a partir do escalão Cadete (nascidos até 10/04/2013).',
                    eventoRef: 'Taça de Portugal 2027',
                    tempoKumite: '—',
                    contactoFace: 'Consulte o Campeonato Nacional (Infantil / Iniciado / Juvenil).',
                    limitesM: [],
                    limitesF: [],
                    pesosTextoM: '—',
                    pesosTextoF: '—',
                    protecoes: '—',
                },
                notaKataExtra: null,
                notaSeniorExtra: null,
            };
        }
        if (provaSelecionada.value === 'clubes' && dt > '2017-04-24') {
            return {
                escalaoPrincipal: {
                    id: 'nao-aplicavel',
                    nome: 'Não aplicável nesta prova',
                    intervaloTexto: 'O Campeonato Nacional de Clubes inicia no escalão Iniciado (nascidos até 24/04/2017).',
                    eventoRef: 'Camp. Nacional de Clubes 2027',
                    tempoKumite: '—',
                    contactoFace: 'Consulte o Campeonato Nacional Individual (escalão Infantil).',
                    limitesM: [],
                    limitesF: [],
                    pesosTextoM: '—',
                    pesosTextoF: '—',
                    protecoes: '—',
                },
                notaKataExtra: null,
                notaSeniorExtra: null,
            };
        }
        escalaoKumite = lista[0];
    }

    // Regras especiais oficiais do PDF FNK-P 2026/2027 (Kata Sénior vs Kumite Sénior e Sub-21)
    let notaKataExtra = null;
    let notaSeniorExtra = null;

    if (provaSelecionada.value === 'cn') {
        if (dt >= '2009-02-06' && dt <= '2011-02-05') {
            notaKataExtra = 'Elegibilidade Kata Sénior: Nascidos antes de 06/02/2011 podem competir em Kata no escalão Sénior (além de Júnior).';
        }
        if (dt >= '2006-02-06' && dt <= '2009-02-05') {
            notaSeniorExtra = 'Dupla Elegibilidade: Enquadrado em Sub-21 e também elegível para competir em Sénior (Kata e Kumite).';
        }
    } else if (provaSelecionada.value === 'taca') {
        if (dt >= '2009-05-29' && dt <= '2011-05-28') {
            notaKataExtra = 'Elegibilidade Kata Sénior: Nascidos antes de 29/05/2011 podem competir em Kata Sénior na Taça de Portugal.';
        }
        if (dt >= '2006-04-11' && dt <= '2009-04-10') {
            notaSeniorExtra = 'Dupla Elegibilidade: Enquadrado em Sub-21 e também elegível para Sénior na Taça de Portugal.';
        }
    } else if (provaSelecionada.value === 'clubes') {
        if (dt >= '2009-04-24' && dt <= '2011-04-23') {
            notaKataExtra = 'Elegibilidade Kata Sénior: Nascidos antes de 24/04/2011 podem integrar equipas de Kata Sénior.';
        }
    }

    return {
        escalaoPrincipal: escalaoKumite,
        notaKataExtra,
        notaSeniorExtra,
    };
});

// =========================================================================
// 5. CÁLCULO DA CATEGORIA DE PESO EXATA (ARTIGO 8.º FNK-P)
// =========================================================================
const categoriaPesoCalculada = computed(() => {
    const esc = resultadoEnquadramento.value?.escalaoPrincipal;
    if (!esc) return { categoria: '—', margemTexto: '', todasCategorias: [] };

    const limites = genero.value === 'M' ? esc.limitesM : esc.limitesF;
    const peso = Number(pesoAtual.value);

    if (!limites || limites.length === 0) {
        return {
            categoria: genero.value === 'M' ? esc.pesosTextoM : esc.pesosTextoF,
            margemTexto: 'Neste escalão não há divisão fixa no Artigo 8.º; a organização define os grupos na circular da prova.',
            todasCategorias: [],
        };
    }

    const todasCategorias = [...limites.map((l) => `-${l} kg`), `+${limites[limites.length - 1]} kg`];

    if (!peso || peso <= 0) {
        return {
            categoria: 'Introduza o peso (kg)',
            margemTexto: 'Insira o seu peso atual para calcular a categoria oficial FNK-P.',
            todasCategorias,
        };
    }

    for (let i = 0; i < limites.length; i++) {
        const limite = limites[i];
        if (peso <= limite) {
            const margemSuperior = (limite - peso).toFixed(1);
            const limiteInferior = i > 0 ? limites[i - 1] : null;
            const diferencaInferior = limiteInferior ? (peso - limiteInferior).toFixed(1) : null;

            let margemTexto = `Está ${margemSuperior} kg abaixo do limite máximo desta categoria (${limite}.0 kg).`;
            if (diferencaInferior && Number(diferencaInferior) <= 2.5) {
                margemTexto += ` Está apenas ${diferencaInferior} kg acima da categoria -${limiteInferior} kg.`;
            }

            return {
                categoria: `-${limite} kg`,
                margemTexto,
                todasCategorias,
            };
        }
    }

    const ultimoLimite = limites[limites.length - 1];
    const acima = (peso - ultimoLimite).toFixed(1);
    return {
        categoria: `+${ultimoLimite} kg`,
        margemTexto: `Está ${acima} kg acima do limite de ${ultimoLimite}.0 kg (categoria superior do escalão).`,
        todasCategorias,
    };
});
</script>

<template>
    <Head title="Calculadora Oficial de Escalões e Pesos 2026/2027 (FNK-P) | K'astelo" />

    <div class="min-h-screen flex flex-col bg-offwhite text-obsidian selection:bg-crimson selection:text-white overflow-x-hidden">
        <!-- HEADER -->
        <header class="sticky top-0 z-50 bg-obsidian/95 backdrop-blur-md border-b border-white/10">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-18 py-3 flex items-center justify-between gap-4">
                <Link :href="route('links-uteis')" class="flex items-center gap-2.5">
                    <img :src="logoKastelo" alt="K'astelo" class="w-10 h-10 object-contain rounded-lg">
                    <div>
                        <span class="font-display font-bold text-lg tracking-wider text-white block leading-none">K'ASTELO</span>
                        <span class="text-[9px] font-semibold tracking-[0.22em] text-stoneGold uppercase">Mapa de Idades FNK-P 2026/2027</span>
                    </div>
                </Link>

                <div class="flex items-center gap-2.5">
                    <Link :href="route('links-uteis')" class="px-3.5 py-2 rounded-xl bg-white/5 hover:bg-white/10 text-gray-300 hover:text-white border border-white/10 text-xs font-semibold transition-colors">
                        ← Links Úteis
                    </Link>
                    <Link :href="`${route('home')}#contactos`" class="hidden sm:inline-flex px-4 py-2 rounded-xl bg-crimson hover:bg-crimson-hover text-white text-xs font-semibold shadow-lg shadow-crimson/20 transition-all">
                        Agendar Aula Experimental
                    </Link>
                </div>
            </div>
        </header>

        <!-- HERO -->
        <section class="bg-obsidian bg-arch-grid text-white py-11 border-b border-white/10 relative overflow-hidden">
            <div class="absolute top-0 right-0 -translate-y-1/4 translate-x-1/4 w-[400px] h-[400px] rounded-full bg-crimson/15 blur-[110px] pointer-events-none"></div>

            <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-3">
                <div class="flex items-center gap-2 text-xs text-gray-400">
                    <Link :href="route('home')" class="hover:text-white transition-colors">Início</Link>
                    <span>/</span>
                    <Link :href="route('links-uteis')" class="hover:text-white transition-colors">Links Úteis</Link>
                    <span>/</span>
                    <span class="text-stoneGold font-semibold">Escalões & Pesos FNK-P 2026/2027</span>
                </div>

                <h1 class="font-display font-bold text-3xl sm:text-4xl text-white">
                    Calculadora de Escalão & Peso • Época 2026/2027
                </h1>
                <p class="text-gray-300 text-sm sm:text-base max-w-2xl leading-relaxed">
                    Calculado rigorosamente com base no <strong class="text-white">Mapa Oficial de Idades da FNK-P (Época 2026/2027)</strong> e nas categorias de peso do <strong class="text-stoneGold">Artigo 8.º do Regulamento Geral de Provas</strong>.
                </p>
            </div>
        </section>

        <!-- CONTEÚDO PRINCIPAL -->
        <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-12">
            <!-- SIMULADOR INTERATIVO -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-7 items-stretch">
                <!-- Formulário de Consulta (Esquerda) -->
                <div class="lg:col-span-5 rounded-2xl bg-white border border-gray-200 p-6 sm:p-7 shadow-2xs flex flex-col justify-between space-y-6">
                    <div class="space-y-5">
                        <div>
                            <span class="text-[11px] font-bold uppercase tracking-[0.2em] text-crimson">Época 2026/2027</span>
                            <h2 class="font-display font-bold text-xl text-obsidian mt-1">Os Seus Dados</h2>
                        </div>

                        <!-- Prova Oficial de Referência -->
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-gray-600 mb-2">
                                Prova Oficial FNK-P
                            </label>
                            <div class="space-y-2">
                                <button
                                    v-for="p in provasOficiais"
                                    :key="p.id"
                                    type="button"
                                    @click="provaSelecionada = p.id"
                                    :class="provaSelecionada === p.id ? 'bg-obsidian text-white border-obsidian shadow-md' : 'bg-offwhite text-obsidian border-gray-200 hover:bg-gray-100'"
                                    class="w-full p-3 rounded-xl border text-left transition-all cursor-pointer"
                                >
                                    <span class="block font-display font-bold text-xs sm:text-sm">{{ p.nome }}</span>
                                    <span :class="provaSelecionada === p.id ? 'text-stoneGold' : 'text-gray-500'" class="block text-[11px] mt-0.5">
                                        {{ p.subtitulo }}
                                    </span>
                                </button>
                            </div>
                        </div>

                        <!-- Data de Nascimento -->
                        <div>
                            <label for="data-nasc" class="block text-xs font-bold uppercase tracking-wider text-gray-600 mb-2">
                                Data de Nascimento
                            </label>
                            <input
                                id="data-nasc"
                                v-model="dataNascimento"
                                type="date"
                                class="w-full px-4 py-3 rounded-xl bg-offwhite border border-gray-200 font-display font-bold text-base text-obsidian focus:outline-none focus:border-obsidian"
                            >
                            <p v-if="idadeRealHoje !== null" class="mt-1.5 text-xs text-gray-500">
                                Idade atual: <strong class="text-obsidian">{{ idadeRealHoje }} anos</strong>
                            </p>
                        </div>

                        <!-- Peso Atual (kg) -->
                        <div>
                            <label for="peso-atual" class="block text-xs font-bold uppercase tracking-wider text-gray-600 mb-2">
                                Peso Atual (kg)
                            </label>
                            <div class="relative">
                                <input
                                    id="peso-atual"
                                    v-model.number="pesoAtual"
                                    type="number"
                                    step="0.1"
                                    min="15"
                                    max="200"
                                    placeholder="Ex: 58.5"
                                    class="w-full px-4 py-3 pr-14 rounded-xl bg-offwhite border border-gray-200 font-display font-bold text-lg text-obsidian focus:outline-none focus:border-obsidian"
                                >
                                <span class="absolute right-4 top-1/2 -translate-y-1/2 font-display font-bold text-sm text-gray-400">
                                    kg
                                </span>
                            </div>
                        </div>

                        <!-- Género -->
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-gray-600 mb-2">
                                Género
                            </label>
                            <div class="grid grid-cols-2 gap-2.5">
                                <button
                                    type="button"
                                    @click="genero = 'M'"
                                    :class="genero === 'M' ? 'bg-obsidian text-white border-obsidian shadow-md' : 'bg-offwhite text-gray-700 border-gray-200 hover:bg-gray-100'"
                                    class="py-3 px-4 rounded-xl border font-display font-bold text-sm transition-all cursor-pointer"
                                >
                                    Masculino
                                </button>
                                <button
                                    type="button"
                                    @click="genero = 'F'"
                                    :class="genero === 'F' ? 'bg-obsidian text-white border-obsidian shadow-md' : 'bg-offwhite text-gray-700 border-gray-200 hover:bg-gray-100'"
                                    class="py-3 px-4 rounded-xl border font-display font-bold text-sm transition-all cursor-pointer"
                                >
                                    Feminino
                                </button>
                            </div>
                        </div>
                    </div>

                    <p class="pt-4 border-t border-gray-100 text-[11px] text-gray-500 leading-relaxed">
                        Fonte: Mapa de Idades FNK-P (Época 2026/2027) e Artigo 8.º do Regulamento Geral de Provas.
                    </p>
                </div>

                <!-- Cartão de Resultado Automático (Direita) -->
                <div v-if="resultadoEnquadramento" class="lg:col-span-7 rounded-2xl bg-obsidian text-white p-6 sm:p-8 border border-white/10 shadow-xl flex flex-col justify-between space-y-6 relative overflow-hidden">
                    <div class="absolute -right-14 -top-14 w-64 h-64 rounded-full bg-crimson/20 blur-3xl pointer-events-none"></div>

                    <div class="relative space-y-5">
                        <!-- Destaque Principal: Escalão + Categoria Exata -->
                        <div class="p-5 rounded-2xl bg-gradient-to-r from-crimson/25 via-white/5 to-stoneGold/15 border border-white/15">
                            <span class="text-[11px] font-bold uppercase tracking-[0.2em] text-stoneGold">
                                Enquadramento Oficial • {{ genero === 'M' ? 'Masculino' : 'Feminino' }}
                            </span>

                            <div class="mt-2 flex flex-wrap items-baseline gap-3">
                                <h2 class="font-display font-bold text-3xl sm:text-4xl text-white">
                                    {{ resultadoEnquadramento.escalaoPrincipal.nome }}
                                </h2>
                                <span
                                    v-if="categoriaPesoCalculada.categoria !== '—'"
                                    class="px-3.5 py-1 rounded-xl bg-crimson text-white font-display font-black text-xl sm:text-2xl shadow-lg"
                                >
                                    {{ categoriaPesoCalculada.categoria }}
                                </span>
                            </div>

                            <p class="text-xs sm:text-sm text-gray-200 mt-2.5 leading-relaxed">
                                {{ categoriaPesoCalculada.margemTexto }}
                            </p>

                            <!-- Pills com todas as categorias do escalão destacando a atual -->
                            <div v-if="categoriaPesoCalculada.todasCategorias.length > 0" class="mt-3.5 pt-3 border-t border-white/10 flex flex-wrap items-center gap-1.5">
                                <span class="text-[10px] uppercase tracking-wider text-gray-400 mr-1">Categorias oficiais FNK-P:</span>
                                <span
                                    v-for="cat in categoriaPesoCalculada.todasCategorias"
                                    :key="cat"
                                    :class="cat === categoriaPesoCalculada.categoria ? 'bg-stoneGold text-obsidian font-black scale-105' : 'bg-white/10 text-gray-300'"
                                    class="px-2.5 py-0.5 rounded-md text-xs font-display transition-all"
                                >
                                    {{ cat }}
                                </span>
                            </div>
                        </div>

                        <!-- Notas de Elegibilidade Kata Sénior / Sub-21 -->
                        <div v-if="resultadoEnquadramento.notaKataExtra" class="p-3.5 rounded-xl bg-stoneGold/15 border border-stoneGold/30 text-xs text-stoneGold leading-relaxed">
                            {{ resultadoEnquadramento.notaKataExtra }}
                        </div>

                        <div v-if="resultadoEnquadramento.notaSeniorExtra" class="p-3.5 rounded-xl bg-stoneGold/15 border border-stoneGold/30 text-xs text-stoneGold leading-relaxed">
                            {{ resultadoEnquadramento.notaSeniorExtra }}
                        </div>

                        <!-- Grelha de Datas de Corte e Tempo -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div class="p-4 rounded-xl bg-white/5 border border-white/10">
                                <span class="block text-[10px] font-bold uppercase tracking-widest text-gray-400">Datas de Nascimento do Escalão</span>
                                <p class="font-display font-bold text-sm sm:text-base text-stoneGold mt-1">
                                    {{ resultadoEnquadramento.escalaoPrincipal.intervaloTexto }}
                                </p>
                                <span class="block text-[11px] text-gray-400 mt-1">
                                    Ref.: {{ resultadoEnquadramento.escalaoPrincipal.eventoRef }}
                                </span>
                            </div>

                            <div class="p-4 rounded-xl bg-white/5 border border-white/10">
                                <span class="block text-[10px] font-bold uppercase tracking-widest text-gray-400">Duração Combate Kumite</span>
                                <p class="font-display font-bold text-lg text-white mt-1">
                                    {{ resultadoEnquadramento.escalaoPrincipal.tempoKumite }}
                                </p>
                            </div>
                        </div>

                        <div class="space-y-3">
                            <div class="p-4 rounded-xl bg-white/5 border border-white/10">
                                <span class="block text-[10px] font-bold uppercase tracking-widest text-crimson">Regra de Contacto à Face (Jodan)</span>
                                <p class="text-xs sm:text-sm text-gray-200 mt-1 leading-relaxed">
                                    {{ resultadoEnquadramento.escalaoPrincipal.contactoFace }}
                                </p>
                            </div>

                            <div class="p-4 rounded-xl bg-white/5 border border-white/10">
                                <span class="block text-[10px] font-bold uppercase tracking-widest text-gray-400">Proteções Obrigatórias</span>
                                <p class="text-xs sm:text-sm text-gray-200 mt-1 leading-relaxed">
                                    {{ resultadoEnquadramento.escalaoPrincipal.protecoes }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="relative pt-3 border-t border-white/10 flex flex-wrap items-center justify-between gap-3 text-xs text-gray-400">
                        <span>Nota: ParaKarate segue datas próprias (ex.: Seniores antes de 19/12/2010).</span>
                        <Link :href="route('scoreboard')" class="text-stoneGold hover:text-white font-semibold">
                            Testar no Scoreboard Kumite →
                        </Link>
                    </div>
                </div>
            </div>

            <!-- TABELA GERAL DE TODOS OS ESCALÕES DA PROVA SELECIONADA -->
            <section class="space-y-4">
                <div>
                    <span class="text-xs font-bold uppercase tracking-[0.2em] text-crimson">Época 2026/2027 • Artigo 8.º FNK-P</span>
                    <h2 class="font-display font-bold text-2xl text-obsidian mt-1">
                        Quadro Oficial de Datas de Nascimento & Pesos
                    </h2>
                </div>

                <div class="rounded-2xl bg-white border border-gray-200 overflow-hidden shadow-2xs">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs sm:text-sm">
                            <thead class="bg-obsidian text-white uppercase text-[11px] font-bold">
                                <tr>
                                    <th class="px-5 py-3.5">Escalão FNK-P</th>
                                    <th class="px-5 py-3.5">Datas de Nascimento</th>
                                    <th class="px-5 py-3.5">Evento / Data Ref.</th>
                                    <th class="px-5 py-3.5">Pesos Masculinos</th>
                                    <th class="px-5 py-3.5">Pesos Femininos</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                <tr
                                    v-for="esc in escaloesConfig"
                                    :key="esc.id"
                                    :class="resultadoEnquadramento?.escalaoPrincipal.id === esc.id ? 'bg-crimson/5 font-semibold' : 'hover:bg-offwhite'"
                                    class="transition-colors"
                                >
                                    <td class="px-5 py-3.5">
                                        <span :class="esc.corBadge" class="inline-block px-2.5 py-1 rounded-lg border text-xs font-display font-bold">
                                            {{ esc.nome }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3.5 font-display font-bold text-obsidian text-xs">{{ esc.intervaloTexto }}</td>
                                    <td class="px-5 py-3.5 text-xs text-gray-600">{{ esc.eventoRef }}</td>
                                    <td class="px-5 py-3.5 text-xs text-gray-700">{{ esc.pesosTextoM }}</td>
                                    <td class="px-5 py-3.5 text-xs text-gray-700">{{ esc.pesosTextoF }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>
        </main>

        <!-- FOOTER -->
        <footer class="bg-obsidian text-gray-400 border-t border-white/10 py-8">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs">
                <p>© {{ new Date().getFullYear() }} K'astelo - Karaté Leiria (karateleiria.pt). Mapa Oficial de Idades FNK-P 2026/2027 & Artigo 8.º.</p>
                <Link :href="route('links-uteis')" class="text-stoneGold hover:text-white font-semibold">← Voltar a Links Úteis</Link>
            </div>
        </footer>
    </div>
</template>
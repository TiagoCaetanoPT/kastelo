<script setup>
import { ref, onMounted, onUnmounted } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import logoKastelo from '../../images/logo_kastelo_bg_black.png';

const props = defineProps({
    polos: { type: Array, default: () => [] },
});

const page = usePage();

// 1. Mobile Menu
const mobileMenuOpen = ref(false);

// 2. Modalidades & Escalões
const activeProgram = ref('infantil');
const programsData = {
    infantil: {
        badge: 'Dos 3 aos 6 anos',
        title: 'Karaté Infantil — Psicomotricidade & Disciplina Lúdica',
        subtitle: 'Os primeiros passos no tatami em Leiria com foco no desenvolvimento motor, atenção e respeito.',
        description: 'Nesta etapa fundamental do crescimento, utilizamos exercícios lúdicos estruturados para desenvolver o equilíbrio, a coordenação motora bilateral, a lateralidade e a capacidade de escuta. As crianças aprendem os valores do Dojo (etiqueta, entreajuda e foco) num ambiente positivo e seguro.',
        objectives: [
            'Desenvolvimento psicomotor, agilidade e coordenação',
            'Atenção, foco e cumprimento de regras em grupo',
            'Autoconfiança e gestão emocional saudável',
            'Introdução às posturas e defesas básicas do Karaté'
        ],
        scheduleHint: '4ª e 6ª Feira (18:15 – 19:00) • Tatami EVA de alta absorção',
        ctaText: 'Agendar Aula Infantil Gratuita'
    },
    jovem: {
        badge: 'Dos 7 aos 13 anos',
        title: 'Karaté Jovem — Fundamentos Shotokan/JKA & Caráter',
        subtitle: 'Consolidação técnica, superação pessoal e espírito de equipa durante a idade escolar.',
        description: 'Programa estruturado segundo o currículo técnico Shotokan & JKA. Os jovens praticantes evoluem progressivamente nas graduações (cintos), dominando sequências de Kihon, Kata e exercícios controlados de Kumite, refletindo maior concentração e resiliência no rendimento escolar.',
        objectives: [
            'Domínio progressivo de Kihon, Kata e Kumite controlado',
            'Progressão oficial de cintos',
            'Reforço da autoestima, postura e resiliência mental',
            'Participação opcional em estágios e encontros juvenis'
        ],
        scheduleHint: '4ª e 6ª Feira (18:15 – 19:00) ou 2ª e 5ª Feira na Maceira',
        ctaText: 'Agendar Aula Jovem Gratuita'
    },
    adultos: {
        badge: 'A partir dos 14 anos',
        title: 'Adultos & Manutenção — Condição Física & Defesa Pessoal',
        subtitle: 'Treino completo de corpo e mente para iniciantes ou praticantes graduados.',
        description: 'Ideal para quem procura uma atividade física exigente, técnica e libertadora do stress diário. As sessões combinam mobilidade articular, condicionamento cardiovascular, técnica tradicional Shotokan/JKA e aplicações práticas de defesa pessoal, respeitando a condição física inicial de cada aluno.',
        objectives: [
            'Melhoria da força funcional, flexibilidade e resistência',
            'Técnicas eficazes de defesa pessoal e controlo de distância',
            'Redução de stress e aumento do foco mental',
            'Percurso de graduação até Cinto Negro (Dan)'
        ],
        scheduleHint: '3ª Feira (19:00 – 20:00) ou 2ª e 4ª Feira (19:10 – 20:20)',
        ctaText: 'Agendar Aula Adultos Gratuita'
    },
    competicao: {
        badge: 'Atletas Federados',
        title: 'Squad de Competição — Alto Rendimento (Kata & Kumite)',
        subtitle: 'Preparação técnica, tática e física para provas regionais e nacionais FNK-P.',
        description: 'Treino específico complementar orientado pelo Treinador Tiago Caetano para atletas que representam a K\'astelo - Karaté Leiria no circuito oficial da Federação Nacional de Karaté - Portugal (FNK-P) e ANAM. Foco na explosividade, precisão regulamentar WKF, estratégia de combate e gestão competitiva.',
        objectives: [
            'Especialização técnica nas vertentes de Kata e/ou Kumite',
            'Simulação de combate e análise tática segundo regras oficiais',
            'Preparação física específica (potência, velocidade e agilidade)',
            'Acompanhamento presencial em torneios regionais e nacionais'
        ],
        scheduleHint: 'Sábados (10:00 – 12:00) + Treinos regulares semanais',
        ctaText: 'Marcar Avaliação Técnica'
    }
};

// 3. Filtro de Polos
const activePole = ref('all');

// 4. FAQ Accordion
const openFaqIndex = ref(0);
const faqs = [
    {
        q: "Qual é a idade mínima para começar a praticar Karaté na K'astelo?",
        a: "Aceitamos crianças a partir dos <strong>3 anos de idade</strong> na turma de <em>Karaté Infantil</em>. Nesta fase, o treino é focado no desenvolvimento psicomotor, equilíbrio, lateralidade, atenção e regras básicas de convivência e respeito, sempre através de uma abordagem pedagógica adaptada à idade. Não existe limite máximo de idade: temos praticantes adolescentes e adultos que iniciam do zero."
    },
    {
        q: "Como funciona a aula experimental gratuita e o que devo levar?",
        a: "A primeira aula é <strong>100% gratuita e sem qualquer compromisso</strong>. Basta agendar através do nosso formulário ou WhatsApp para reservarmos vaga na turma adequada. Para esta primeira sessão, o aluno só precisa de trazer roupa desportiva confortável (t-shirt e calças de fato de treino). A prática no tatami é feita descalço."
    },
    {
        q: "Os alunos têm seguro desportivo e filiação federativa oficial?",
        a: "Sim. A K'astelo - Karaté Leiria é uma escola oficialmente filiada na <strong>Federação Nacional de Karaté - Portugal (FNK-P)</strong> e na <strong>ANAM</strong>. Todos os alunos inscritos ficam cobertos por seguro desportivo obrigatório e possuem cédula/registo federativo oficial, garantindo total proteção durante os treinos, exames de graduação e eventos."
    },
    {
        q: "Como funcionam as graduações (exames de cinto) e o equipamento inicial?",
        a: "Ao formalizar a inscrição na escola, o aluno recebe o <strong>Welcome Pack</strong> que inclui o <em>Karategi</em> (fato oficial de Karaté). Ao longo da época desportiva, realizam-se exames de graduação avaliados segundo o programa técnico da ANAM e homologados pela FNK-P."
    },
    {
        q: "É obrigatório participar em competições?",
        a: "Não. A competição é totalmente opcional. Muitos dos nossos alunos em Leiria praticam Karaté pelo bem-estar físico, defesa pessoal, disciplina e superação pessoal. Para quem demonstra interesse e aptidão competitiva, dispomos do <strong>Squad de Competição</strong> com preparação específica em Kata e Kumite."
    }
];

function toggleFaq(index) {
    openFaqIndex.value = openFaqIndex.value === index ? -1 : index;
}

// 5. Formulários (Inline & Modal)
const trialModalOpen = ref(false);
const inlineSubmitting = ref(false);
const inlineSuccessSummary = ref('');
const modalSubmitting = ref(false);
const modalSuccessSummary = ref('');

const inlineForm = ref({
    website: '',
    name: '',
    ageGroup: '',
    phone: '',
    pole: 'Leiria',
    message: ''
});

const modalForm = ref({
    website: '',
    name: '',
    ageGroup: '',
    phone: '',
    pole: 'Leiria',
    message: ''
});

function openTrialModal(preselectPole = '', preselectAgeHint = '') {
    modalSuccessSummary.value = '';
    if (preselectPole) {
        if (preselectPole.toLowerCase().includes('maceira')) modalForm.value.pole = 'Maceira';
        else if (preselectPole.toLowerCase().includes('indiferente')) modalForm.value.pole = 'Indiferente / Aconselhamento';
        else modalForm.value.pole = 'Leiria';
    }
    if (preselectAgeHint) {
        if (preselectAgeHint.includes('3') || preselectAgeHint.includes('4')) modalForm.value.ageGroup = 'Karaté Infantil (3–6 anos)';
        else if (preselectAgeHint.includes('7')) modalForm.value.ageGroup = 'Karaté Jovem (7–13 anos)';
        else if (preselectAgeHint.includes('14')) modalForm.value.ageGroup = 'Adultos & Manutenção (+14 anos)';
        else if (preselectAgeHint.includes('Federados')) modalForm.value.ageGroup = 'Squad de Competição';
    }
    trialModalOpen.value = true;
    document.body.style.overflow = 'hidden';
}

function closeTrialModal() {
    trialModalOpen.value = false;
    document.body.style.overflow = '';
}

async function submitBooking(source) {
    const isModal = source === 'modal';
    const data = isModal ? modalForm.value : inlineForm.value;
    if (isModal) modalSubmitting.value = true;
    else inlineSubmitting.value = true;

    try {
        const res = await axios.post(route('aula-experimental.store'), data);
        if (res.data?.success) {
            const summary = `Registámos o pedido de aula experimental gratuita para <strong>${data.name}</strong> (${data.ageGroup}) no polo <strong>${data.pole}</strong>. Entraremos em contacto brevemente via WhatsApp para confirmar o dia e hora.`;
            if (isModal) {
                modalSuccessSummary.value = summary;
                modalForm.value = { website: '', name: '', ageGroup: '', phone: '', pole: 'Leiria', message: '' };
            } else {
                inlineSuccessSummary.value = summary;
                inlineForm.value = { website: '', name: '', ageGroup: '', phone: '', pole: 'Leiria', message: '' };
            }
        }
    } catch (err) {
        alert(err.response?.data?.message || 'Não foi possível enviar o pedido neste momento. Por favor contacte-nos via WhatsApp.');
    } finally {
        if (isModal) modalSubmitting.value = false;
        else inlineSubmitting.value = false;
    }
}

function handleKeydown(e) {
    if (e.key === 'Escape' && trialModalOpen.value) closeTrialModal();
}

onMounted(() => window.addEventListener('keydown', handleKeydown));
onUnmounted(() => window.removeEventListener('keydown', handleKeydown));
</script>

<template>
    <Head title="K'astelo - Karaté Leiria | Escola de Karaté Shotokan" />

    <div class="bg-offwhite text-obsidian selection:bg-crimson selection:text-white overflow-x-hidden">
        <!-- 1. STICKY MINIMALIST HEADER -->
        <header id="navbar" class="fixed top-0 inset-x-0 z-50 transition-all duration-300 bg-obsidian/95 backdrop-blur-md border-b border-white/10">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex items-center justify-between h-20">
                    <!-- Brand Emblem + Title -->
                    <a href="#" class="flex items-center gap-3.5 group focus:outline-none">
                        <div class="relative w-11 h-11 flex items-center justify-center">
                            <img :src="logoKastelo" alt="K'astelo - Karaté Leiria" class="h-full w-full object-contain rounded-lg">
                        </div>
                        <div class="flex flex-col">
                            <span class="font-display font-bold text-xl tracking-wider text-white leading-none">K'ASTELO</span>
                            <span class="text-[10px] font-semibold tracking-[0.24em] text-stoneGold uppercase mt-1">Karaté Leiria</span>
                        </div>
                    </a>

                    <!-- Desktop Navigation -->
                    <nav class="hidden lg:flex items-center gap-7">
                        <a href="#escola" class="text-sm font-medium text-gray-300 hover:text-white transition-colors">A Escola</a>
                        <a href="#modalidades" class="text-sm font-medium text-gray-300 hover:text-white transition-colors">Modalidades</a>
                        <a href="#metodologia" class="text-sm font-medium text-gray-300 hover:text-white transition-colors">Metodologia</a>
                        <a href="#horarios" class="text-sm font-medium text-gray-300 hover:text-white transition-colors">Horários & Locais</a>
                        <a href="#faq" class="text-sm font-medium text-gray-300 hover:text-white transition-colors">Perguntas Frequentes</a>
                    </nav>

                    <!-- Desktop CTA + Área Técnica + Mobile Hamburger -->
                    <div class="flex items-center gap-2.5">
                        <button type="button" @click="openTrialModal()" class="hidden sm:inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-crimson hover:bg-crimson-hover text-white text-sm font-semibold tracking-tight transition-all shadow-lg shadow-crimson/20 active:scale-[0.98] cursor-pointer">
                            <span>Agendar Aula Experimental</span>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                            </svg>
                        </button>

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

            <!-- Mobile Dropdown Navigation -->
            <div v-if="mobileMenuOpen" class="lg:hidden bg-slateDark border-b border-white/10">
                <div class="px-4 pt-3 pb-6 space-y-2">
                    <a href="#escola" @click="mobileMenuOpen = false" class="block px-4 py-3 rounded-xl text-base font-medium text-gray-200 hover:bg-white/5 hover:text-white">A Escola</a>
                    <a href="#modalidades" @click="mobileMenuOpen = false" class="block px-4 py-3 rounded-xl text-base font-medium text-gray-200 hover:bg-white/5 hover:text-white">Modalidades & Escalões</a>
                    <a href="#metodologia" @click="mobileMenuOpen = false" class="block px-4 py-3 rounded-xl text-base font-medium text-gray-200 hover:bg-white/5 hover:text-white">Metodologia</a>
                    <a href="#horarios" @click="mobileMenuOpen = false" class="block px-4 py-3 rounded-xl text-base font-medium text-gray-200 hover:bg-white/5 hover:text-white">Horários & Locais</a>
                    <a href="#faq" @click="mobileMenuOpen = false" class="block px-4 py-3 rounded-xl text-base font-medium text-gray-200 hover:bg-white/5 hover:text-white">Perguntas Frequentes</a>
                    <Link :href="page.props.auth?.user ? route('dashboard') : route('login')" class="block px-4 py-3 rounded-xl text-base font-medium text-stoneGold hover:bg-white/5">
                        {{ page.props.auth?.user ? 'Painel Dojo' : 'Área Técnica (Treinadores)' }}
                    </Link>
                    <div class="pt-3">
                        <button type="button" @click="mobileMenuOpen = false; openTrialModal()" class="w-full py-3.5 px-5 rounded-xl bg-crimson hover:bg-crimson-hover text-white font-semibold text-center shadow-lg shadow-crimson/20">
                            Agendar Aula Experimental Gratuita
                        </button>
                    </div>
                </div>
            </div>
        </header>

        <!-- 2. HERO SECTION -->
        <section class="relative pt-32 pb-20 lg:pt-44 lg:pb-28 bg-obsidian bg-arch-grid text-white overflow-hidden">
            <div class="absolute top-0 right-0 -translate-y-1/4 translate-x-1/4 w-[520px] h-[520px] rounded-full bg-crimson/10 blur-[120px] pointer-events-none"></div>
            <div class="absolute bottom-0 left-0 translate-y-1/3 -translate-x-1/4 w-[420px] h-[420px] rounded-full bg-stoneGold/10 blur-[100px] pointer-events-none"></div>

            <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 lg:gap-10 items-center">
                    <div class="lg:col-span-7 space-y-8 animate-fade-up">
                        <div class="inline-flex items-center gap-2.5 px-3.5 py-1.5 rounded-full bg-slateCard border border-white/10 text-xs font-medium text-gray-300">
                            <span class="w-2 h-2 rounded-full bg-crimson animate-pulse"></span>
                            <span>Leiria, Portugal • Escola de Karaté Shotokan</span>
                        </div>

                        <h1 class="font-display font-bold text-4xl sm:text-5xl lg:text-6xl tracking-tight text-white leading-[1.1]">
                            Karaté em Leiria.<br>
                            <span class="text-transparent bg-clip-text bg-gradient-to-r from-white via-gray-200 to-stoneGold">
                                Disciplina, Técnica e Evolução.
                            </span>
                        </h1>

                        <p class="text-base sm:text-lg text-gray-300 max-w-2xl leading-relaxed">
                            Formação desportiva e marcial de excelência em Leiria, enraizada na tradição <strong class="text-white font-semibold">Shotokan & JKA</strong> e sustentada pela ciência do desporto moderna. Treino estruturado para crianças, jovens, adultos e atletas de competição com enquadramento oficial <strong class="text-white font-semibold">FNK-P e ANAM</strong>.
                        </p>

                        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-4 pt-2">
                            <button type="button" @click="openTrialModal()" class="inline-flex items-center justify-center gap-3 px-7 py-4 rounded-xl bg-crimson hover:bg-crimson-hover text-white font-semibold text-base transition-all shadow-xl shadow-crimson/25 active:scale-[0.98] cursor-pointer">
                                <span>Marcar Aula Experimental Gratuita</span>
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"/>
                                </svg>
                            </button>
                            <a href="#modalidades" class="inline-flex items-center justify-center gap-2 px-7 py-4 rounded-xl bg-slateCard hover:bg-white/10 text-white border border-white/15 font-semibold text-base transition-all">
                                <span>Conhecer as Turmas</span>
                            </a>
                        </div>

                        <div class="pt-6 border-t border-white/10 grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <div class="flex items-center gap-3">
                                <div class="w-9 h-9 rounded-lg bg-white/5 border border-white/10 flex items-center justify-center shrink-0 text-crimson">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                                    </svg>
                                </div>
                                <div class="text-xs">
                                    <p class="font-semibold text-white">Filiado ANAM & FNK-P</p>
                                    <p class="text-gray-400">Reconhecimento federativo</p>
                                </div>
                            </div>

                            <div class="flex items-center gap-3">
                                <div class="w-9 h-9 rounded-lg bg-white/5 border border-white/10 flex items-center justify-center shrink-0 text-stoneGold">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/>
                                    </svg>
                                </div>
                                <div class="text-xs">
                                    <p class="font-semibold text-white">Treinador Grau I (IPDJ)</p>
                                    <p class="text-gray-400">Certificação oficial</p>
                                </div>
                            </div>

                            <div class="flex items-center gap-3">
                                <div class="w-9 h-9 rounded-lg bg-white/5 border border-white/10 flex items-center justify-center shrink-0 text-white">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    </svg>
                                </div>
                                <div class="text-xs">
                                    <p class="font-semibold text-white">Todas as Idades & Competição</p>
                                    <p class="text-gray-400">A partir dos 3 anos</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Right Column: Brand Card -->
                    <div class="lg:col-span-5">
                        <div class="relative rounded-2xl bg-slateDark border border-white/10 p-6 sm:p-8 shadow-2xl">
                            <div class="flex items-center justify-between pb-6 border-b border-white/10">
                                <div>
                                    <span class="text-[11px] font-semibold uppercase tracking-[0.2em] text-stoneGold">Identidade & Linhagem</span>
                                    <h2 class="font-display font-bold text-xl text-white mt-1">Dojo K'astelo de Leiria</h2>
                                </div>
                                <div class="w-12 h-12 rounded-xl bg-crimson/10 border border-crimson/50 hanko-seal flex flex-col items-center justify-center text-crimson select-none">
                                    <span class="text-xs font-bold leading-none">空手</span>
                                    <span class="text-[10px] font-bold leading-none mt-0.5">道場</span>
                                </div>
                            </div>

                            <div class="my-6 relative rounded-xl bg-obsidian border border-white/5 p-6 overflow-hidden">
                                <img :src="logoKastelo" alt="K'astelo - Karaté Leiria" class="w-full object-contain rounded-lg h-48">
                            </div>

                            <div class="space-y-3 text-sm">
                                <div class="flex items-center justify-between py-2 border-b border-white/5">
                                    <span class="text-gray-400">Estilo Técnico</span>
                                    <span class="font-semibold text-white">Shotokan</span>
                                </div>
                                <div class="flex items-center justify-between py-2 border-b border-white/5">
                                    <span class="text-gray-400">Welcome Pack Inscrição</span>
                                    <span class="font-semibold text-stoneGold">Karategi incluído</span>
                                </div>
                                <div class="flex items-center justify-between pt-1">
                                    <span class="text-gray-400">Primeira Experiência</span>
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-md bg-crimson/20 text-crimson font-semibold text-xs">
                                        1 Aula gratuita sem compromisso
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- 3. A ESCOLA & O TREINADOR -->
        <section id="escola" class="py-20 lg:py-28 bg-offwhite">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="max-w-3xl">
                    <span class="text-xs font-bold uppercase tracking-[0.2em] text-crimson">A Escola & Identidade</span>
                    <h2 class="font-display font-bold text-3xl sm:text-4xl text-obsidian mt-2 tracking-tight">
                        Enraizada em Leiria. Comprometida com a excelência técnica e humana.
                    </h2>
                    <p class="text-gray-600 text-base sm:text-lg mt-4 leading-relaxed">
                        A <strong class="text-obsidian">K'astelo - Karaté Leiria</strong> nasce com uma visão clara: elevar o ensino do Karaté na região de Leiria através de uma metodologia rigorosa, pedagógica e estruturada. Inspirada na solidez histórica do Castelo de Leiria e nos princípios eternos do <em>Dojo Kun</em>, a escola une a autenticidade do Karaté Shotokan e da linhagem JKA ao treino desportivo contemporâneo.
                    </p>
                </div>

                <div class="mt-14 grid grid-cols-1 lg:grid-cols-12 gap-8 items-stretch">
                    <div id="metodologia" class="lg:col-span-7 flex flex-col justify-between gap-6">
                        <div class="p-6 sm:p-7 rounded-2xl bg-white border border-gray-200/80 shadow-sm hover:border-obsidian/30 transition-all">
                            <div class="flex items-start gap-4">
                                <div class="w-11 h-11 rounded-xl bg-obsidian text-white flex items-center justify-center font-display font-bold text-base shrink-0">01</div>
                                <div>
                                    <h3 class="font-display font-bold text-xl text-obsidian">Rigor Técnico (Kihon, Kata & Kumite)</h3>
                                    <p class="text-gray-600 text-sm sm:text-base mt-2 leading-relaxed">
                                        Ensino progressivo e fundamentado na biomecânica correta. Trabalhamos os três pilares do Karaté tradicional e desportivo — técnica base (Kihon), formas codificadas (Kata) e combate controlado (Kumite) — respeitando o ritmo de maturação de cada aluno.
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div class="p-6 sm:p-7 rounded-2xl bg-white border border-gray-200/80 shadow-sm hover:border-obsidian/30 transition-all">
                            <div class="flex items-start gap-4">
                                <div class="w-11 h-11 rounded-xl bg-crimson text-white flex items-center justify-center font-display font-bold text-base shrink-0">02</div>
                                <div>
                                    <h3 class="font-display font-bold text-xl text-obsidian">Formação Humana & Resiliência</h3>
                                    <p class="text-gray-600 text-sm sm:text-base mt-2 leading-relaxed">
                                        Mais do que ensinar a defender, formamos caráter. A etiqueta no tatami promove o respeito mútuo, a concentração, a autoconfiança e o autocontrolo — ferramentas essenciais que os nossos alunos transportam para a escola, a família e a vida profissional.
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div class="p-6 sm:p-7 rounded-2xl bg-white border border-gray-200/80 shadow-sm hover:border-obsidian/30 transition-all">
                            <div class="flex items-start gap-4">
                                <div class="w-11 h-11 rounded-xl bg-stoneGold text-obsidian flex items-center justify-center font-display font-bold text-base shrink-0">03</div>
                                <div>
                                    <h3 class="font-display font-bold text-xl text-obsidian">Preparação Competitiva & Progressão Oficial</h3>
                                    <p class="text-gray-600 text-sm sm:text-base mt-2 leading-relaxed">
                                        Exames de graduação (cintos) oficiais e acompanhamento dedicado para atletas que desejam representar Leiria em torneios regionais, nacionais e estágios técnicos sob a égide da FNK-P e ANAM.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="lg:col-span-5">
                        <div class="h-full rounded-2xl bg-obsidian text-white p-7 sm:p-9 border border-white/10 flex flex-col justify-between relative overflow-hidden">
                            <div class="absolute top-0 right-0 w-40 h-40 bg-crimson/10 rounded-full blur-3xl pointer-events-none"></div>
                            <div>
                                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-lg bg-white/10 text-stoneGold text-xs font-semibold uppercase tracking-wider">
                                    Direção Técnica
                                </div>
                                <div class="mt-6 flex items-center gap-4">
                                    <div class="w-16 h-16 rounded-2xl bg-slateCard border border-white/15 flex items-center justify-center shrink-0">
                                        <span class="font-display font-bold text-2xl text-white tracking-wider">TC</span>
                                    </div>
                                    <div>
                                        <h3 class="font-display font-bold text-2xl text-white">Tiago Caetano</h3>
                                        <p class="text-sm text-crimson font-semibold mt-0.5">Treinador & Fundador</p>
                                    </div>
                                </div>
                                <p class="text-gray-300 text-sm sm:text-base mt-6 leading-relaxed">
                                    Treinador de Karaté certificado com <strong class="text-white">Grau I pelo IPDJ</strong> (Instituto Português do Desporto e Juventude), competidor ativo e treinador com experiência na formação de jovens talentos e atletas de competição nas vertentes de <strong class="text-white">Kata e Kumite</strong>.
                                </p>
                                <p class="text-gray-400 text-sm mt-4 leading-relaxed">
                                    A sua abordagem pedagógica combina a exigência técnica da escola Shotokan/JKA com um ambiente inclusivo, motivador e seguro, onde cada praticante é acompanhado de perto na sua evolução física e mental.
                                </p>
                            </div>

                            <div class="mt-8 pt-6 border-t border-white/10 space-y-3">
                                <div class="flex items-center gap-3 text-xs text-gray-300">
                                    <svg class="w-4 h-4 text-crimson shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                                    <span>Título Profissional de Treinador de Desporto — Grau I (IPDJ)</span>
                                </div>
                                <div class="flex items-center gap-3 text-xs text-gray-300">
                                    <svg class="w-4 h-4 text-crimson shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                                    <span>Filiação Oficial FNK-P (Federação Nacional de Karaté - Portugal)</span>
                                </div>
                                <div class="flex items-center gap-3 text-xs text-gray-300">
                                    <svg class="w-4 h-4 text-crimson shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                                    <span>Membro Associado ANAM (Associação Nacional de Artes Marciais)</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- 4. MODALIDADES & ESCALÕES -->
        <section id="modalidades" class="py-20 lg:py-28 bg-obsidian text-white">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="max-w-2xl">
                    <span class="text-xs font-bold uppercase tracking-[0.2em] text-crimson">Programas de Treino</span>
                    <h2 class="font-display font-bold text-3xl sm:text-4xl text-white mt-2 tracking-tight">Modalidades & Escalões</h2>
                    <p class="text-gray-400 text-base mt-3">Turmas organizadas por faixa etária e nível técnico para garantir segurança, motivação e evolução constante.</p>
                </div>

                <div class="mt-10 flex flex-wrap gap-2.5">
                    <button v-for="(prog, key) in programsData" :key="key" type="button" @click="activeProgram = key"
                        :class="activeProgram === key ? 'bg-crimson text-white shadow-lg shadow-crimson/20' : 'bg-slateCard text-gray-300 hover:text-white border border-white/10'"
                        class="px-5 py-3 rounded-xl text-sm font-semibold transition-all cursor-pointer">
                        {{ key === 'infantil' ? 'Karaté Infantil (3–6 anos)' : key === 'jovem' ? 'Karaté Jovem (7–13 anos)' : key === 'adultos' ? 'Adultos & Manutenção (+14 anos)' : 'Squad de Competição (Kata & Kumite)' }}
                    </button>
                </div>

                <div class="mt-8 rounded-2xl bg-slateDark border border-white/10 p-6 sm:p-10 transition-all">
                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                        <div class="lg:col-span-7 space-y-4">
                            <span class="inline-flex items-center px-3 py-1 rounded-lg bg-crimson/15 border border-crimson/40 text-crimson text-xs font-bold uppercase tracking-wider">
                                {{ programsData[activeProgram].badge }}
                            </span>
                            <h3 class="font-display font-bold text-2xl sm:text-3xl text-white">{{ programsData[activeProgram].title }}</h3>
                            <p class="text-stoneGold font-medium text-sm sm:text-base">{{ programsData[activeProgram].subtitle }}</p>
                            <p class="text-gray-300 text-sm sm:text-base leading-relaxed">{{ programsData[activeProgram].description }}</p>
                            <div class="pt-3 flex flex-col sm:flex-row sm:items-center gap-4">
                                <button type="button" @click="openTrialModal('', programsData[activeProgram].badge)" class="inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-xl bg-crimson hover:bg-crimson-hover text-white text-sm font-semibold transition-all shadow-lg shadow-crimson/20 cursor-pointer">
                                    <span>{{ programsData[activeProgram].ctaText }}</span>
                                    <span>→</span>
                                </button>
                                <span class="text-xs text-gray-400">{{ programsData[activeProgram].scheduleHint }}</span>
                            </div>
                        </div>

                        <div class="lg:col-span-5 rounded-2xl bg-obsidian border border-white/10 p-6">
                            <h4 class="font-display font-bold text-sm uppercase tracking-wider text-gray-400 mb-4">Objetivos & Competências</h4>
                            <ul class="space-y-3.5">
                                <li v-for="obj in programsData[activeProgram].objectives" :key="obj" class="flex items-start gap-3 text-sm text-gray-200">
                                    <svg class="w-5 h-5 text-crimson shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                    </svg>
                                    <span>{{ obj }}</span>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- 5. LOCAIS DE TREINO & HORÁRIOS -->
        <section id="horarios" class="py-20 lg:py-28 bg-offwhite">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6">
                    <div class="max-w-2xl">
                        <span class="text-xs font-bold uppercase tracking-[0.2em] text-crimson">Onde Treinamos em Leiria</span>
                        <h2 class="font-display font-bold text-3xl sm:text-4xl text-obsidian mt-2 tracking-tight">Locais de Treino & Horários</h2>
                        <p class="text-gray-600 text-base mt-3">Operamos em polos estratégicos na cidade de Leiria, equipados com pavimento técnico em <strong class="text-obsidian">tatami EVA de alta densidade</strong> para máxima segurança e absorção de impacto.</p>
                    </div>

                    <div class="inline-flex items-center gap-3.5 px-5 py-3.5 rounded-2xl bg-white border border-stoneGold/40 shadow-sm">
                        <div class="w-10 h-10 rounded-xl bg-stoneGold/15 text-obsidian flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                            </svg>
                        </div>
                        <div class="text-xs sm:text-sm">
                            <p class="font-bold text-obsidian">Welcome Pack Oficial na Inscrição</p>
                            <p class="text-gray-600">Inclui Karategi (fato de karaté) + cinto branco + seguro desportivo.</p>
                        </div>
                    </div>
                </div>

                <!-- Pole Filter -->
                <div class="mt-10 flex flex-wrap items-center gap-3">
                    <span class="text-xs font-bold uppercase tracking-wider text-gray-500 mr-1">Filtrar Polo:</span>
                    <button type="button" @click="activePole = 'all'" :class="activePole === 'all' ? 'bg-obsidian text-white' : 'bg-white text-gray-700 border border-gray-200'" class="px-4 py-2 rounded-xl text-sm font-semibold transition-all cursor-pointer">Todos</button>
                    <button type="button" @click="activePole = 'andrinos'" :class="activePole === 'andrinos' ? 'bg-obsidian text-white' : 'bg-white text-gray-700 border border-gray-200'" class="px-4 py-2 rounded-xl text-sm font-semibold transition-all cursor-pointer">Leiria Centro (Andrinos)</button>
                    <button type="button" @click="activePole = 'maceira'" :class="activePole === 'maceira' ? 'bg-obsidian text-white' : 'bg-white text-gray-700 border border-gray-200'" class="px-4 py-2 rounded-xl text-sm font-semibold transition-all cursor-pointer">Maceira</button>
                    <button type="button" @click="activePole = 'parceiros'" :class="activePole === 'parceiros' ? 'bg-obsidian text-white' : 'bg-white text-gray-700 border border-gray-200'" class="px-4 py-2 rounded-xl text-sm font-semibold transition-all cursor-pointer">Polos Parceiros & Competição</button>
                </div>

                <!-- Schedule Grid -->
                <div class="mt-8 grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Polo 1: Andrinos -->
                    <div v-if="activePole === 'all' || activePole === 'andrinos'" class="rounded-2xl bg-white border border-gray-200/90 p-6 sm:p-8 shadow-sm flex flex-col justify-between">
                        <div>
                            <div class="pb-5 border-b border-gray-100">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-crimson/10 text-crimson text-xs font-bold">Leiria Centro</span>
                                <h3 class="font-display font-bold text-xl text-obsidian mt-2">Andrinos — Leiria Centro</h3>
                                <p class="text-sm text-gray-500 mt-0.5">Centro Recreativo Andrinense</p>
                                <div class="mt-4 relative w-full h-[180px] rounded-xl overflow-hidden bg-gray-100 border border-gray-200/70">
                                    <iframe title="Mapa Polo Andrinos" src="https://maps.google.com/maps?q=Karate+Leiria+-+Os+Raposinhos,+Leiria,+Portugal&t=&z=14&ie=UTF8&iwloc=&output=embed" class="absolute inset-0 w-full h-full border-0" loading="lazy"></iframe>
                                </div>
                            </div>
                            <div class="mt-5 space-y-3">
                                <div class="flex items-center justify-between p-3.5 rounded-xl bg-offwhite border border-gray-100">
                                    <div>
                                        <p class="text-xs font-bold uppercase tracking-wider text-crimson">4ª e 6ª Feira</p>
                                        <p class="font-semibold text-obsidian text-sm mt-0.5">Karaté Infantil (4–6 anos)</p>
                                        <p class="font-semibold text-obsidian text-sm mt-0.5">Karaté Jovem (7+ anos)</p>
                                    </div>
                                    <span class="font-display font-bold text-sm text-obsidian bg-white px-3 py-1.5 rounded-lg border border-gray-200">18:15 – 19:00</span>
                                </div>
                            </div>
                        </div>
                        <div class="mt-6 pt-5 border-t border-gray-100 flex items-center justify-between">
                            <span class="text-xs text-gray-500">Tatami EVA • Vestiários completos</span>
                            <button type="button" @click="openTrialModal('Leiria')" class="text-sm font-bold text-crimson hover:text-crimson-hover cursor-pointer">Experimentar neste polo →</button>
                        </div>
                    </div>

                    <!-- Polo 2: Maceira -->
                    <div v-if="activePole === 'all' || activePole === 'maceira'" class="rounded-2xl bg-white border border-gray-200/90 p-6 sm:p-8 shadow-sm flex flex-col justify-between">
                        <div>
                            <div class="pb-5 border-b border-gray-100">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-crimson/10 text-crimson text-xs font-bold">Maceira, Leiria</span>
                                <h3 class="font-display font-bold text-xl text-obsidian mt-2">Maceira</h3>
                                <p class="text-sm text-gray-500 mt-0.5">Centro Popular e Recreativo da Pocariça</p>
                                <div class="mt-4 relative w-full h-[180px] rounded-xl overflow-hidden bg-gray-100 border border-gray-200/70">
                                    <iframe title="Mapa Polo Maceira" src="https://maps.google.com/maps?q=Centro+Popular+e+Recreativo+da+Pocarica,+Maceira,+Leiria&t=&z=15&ie=UTF8&iwloc=&output=embed" class="absolute inset-0 w-full h-full border-0" loading="lazy"></iframe>
                                </div>
                            </div>
                            <div class="mt-5 space-y-3">
                                <div class="flex items-center justify-between p-3.5 rounded-xl bg-offwhite border border-gray-100">
                                    <div>
                                        <p class="text-xs font-bold uppercase tracking-wider text-crimson">2ª Feira</p>
                                        <p class="font-semibold text-obsidian text-sm mt-0.5">Karaté Infantil (3–6 anos) & Jovem (7+ anos)</p>
                                    </div>
                                    <span class="font-display font-bold text-sm text-obsidian bg-white px-3 py-1.5 rounded-lg border border-gray-200">18:15 – 19:00</span>
                                </div>
                                <div class="flex items-center justify-between p-3.5 rounded-xl bg-offwhite border border-gray-100">
                                    <div>
                                        <p class="text-xs font-bold uppercase tracking-wider text-crimson">5ª Feira</p>
                                        <p class="font-semibold text-obsidian text-sm mt-0.5">Karaté Infantil (3–6 anos)</p>
                                    </div>
                                    <span class="font-display font-bold text-sm text-obsidian bg-white px-3 py-1.5 rounded-lg border border-gray-200">18:30 – 19:15</span>
                                </div>
                                <div class="flex items-center justify-between p-3.5 rounded-xl bg-offwhite border border-gray-100">
                                    <div>
                                        <p class="text-xs font-bold uppercase tracking-wider text-crimson">5ª Feira</p>
                                        <p class="font-semibold text-obsidian text-sm mt-0.5">Karaté Jovem (7+ anos)</p>
                                    </div>
                                    <span class="font-display font-bold text-sm text-obsidian bg-white px-3 py-1.5 rounded-lg border border-gray-200">19:15 – 20:00</span>
                                </div>
                                <div class="flex items-center justify-between p-3.5 rounded-xl bg-offwhite border border-gray-100">
                                    <div>
                                        <p class="text-xs font-bold uppercase tracking-wider text-crimson">3ª Feira</p>
                                        <p class="font-semibold text-obsidian text-sm mt-0.5">Adultos & Manutenção (+14 anos)</p>
                                    </div>
                                    <span class="font-display font-bold text-sm text-obsidian bg-white px-3 py-1.5 rounded-lg border border-gray-200">19:00 – 20:00</span>
                                </div>
                            </div>
                        </div>
                        <div class="mt-6 pt-5 border-t border-gray-100 flex items-center justify-between">
                            <span class="text-xs text-gray-500">Tatami EVA • Vestiários completos</span>
                            <button type="button" @click="openTrialModal('Maceira')" class="text-sm font-bold text-crimson hover:text-crimson-hover cursor-pointer">Experimentar neste polo →</button>
                        </div>
                    </div>

                    <!-- Polo 3: Parceiros -->
                    <div v-if="activePole === 'all' || activePole === 'parceiros'" class="md:col-span-2 rounded-2xl bg-white border border-gray-200/90 p-6 sm:p-8 shadow-sm flex flex-col justify-between">
                        <div>
                            <div class="pb-5 border-b border-gray-100">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-obsidian text-white text-xs font-bold">Rede Local & Competição</span>
                                <h3 class="font-display font-bold text-xl text-obsidian mt-2">Polos Parceiros — Freguesias & Escolas de Leiria</h3>
                                <p class="text-sm text-gray-500 mt-0.5">Associações Culturais, Escolas e ATL • Concelho de Leiria</p>
                            </div>
                            <div class="mt-5 grid grid-cols-1 md:grid-cols-3 gap-3">
                                <div class="flex items-center justify-between p-3.5 rounded-xl bg-offwhite border border-gray-100">
                                    <div>
                                        <p class="text-xs font-bold uppercase tracking-wider text-obsidian">2ª e 4ª Feira</p>
                                        <p class="font-semibold text-obsidian text-sm mt-0.5">Iniciação & Jovens (5–13 anos)</p>
                                    </div>
                                    <span class="font-display font-bold text-sm text-obsidian bg-white px-3 py-1.5 rounded-lg border border-gray-200">18:00 – 19:00</span>
                                </div>
                                <div class="flex items-center justify-between p-3.5 rounded-xl bg-offwhite border border-gray-100">
                                    <div>
                                        <p class="text-xs font-bold uppercase tracking-wider text-obsidian">2ª e 4ª Feira</p>
                                        <p class="font-semibold text-obsidian text-sm mt-0.5">Turma Geral & Graduados</p>
                                    </div>
                                    <span class="font-display font-bold text-sm text-obsidian bg-white px-3 py-1.5 rounded-lg border border-gray-200">19:10 – 20:20</span>
                                </div>
                                <div class="flex items-center justify-between p-3.5 rounded-xl bg-obsidian text-white">
                                    <div>
                                        <p class="text-xs font-bold uppercase tracking-wider text-stoneGold">Sábado (Treino Específico)</p>
                                        <p class="font-semibold text-white text-sm mt-0.5">Squad de Competição</p>
                                    </div>
                                    <span class="font-display font-bold text-sm text-white bg-white/10 px-3 py-1.5 rounded-lg border border-white/15">10:00 – 12:00</span>
                                </div>
                            </div>
                        </div>
                        <div class="mt-6 pt-5 border-t border-gray-100 flex items-center justify-between">
                            <span class="text-xs text-gray-500">Parcerias institucionais e escolares</span>
                            <button type="button" @click="openTrialModal('Indiferente / Aconselhamento')" class="text-sm font-bold text-crimson hover:text-crimson-hover cursor-pointer">Consultar polo mais próximo →</button>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- 6. FAQ ACCORDION -->
        <section id="faq" class="py-20 lg:py-28 bg-white border-t border-gray-200/70">
            <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="text-center max-w-2xl mx-auto">
                    <span class="text-xs font-bold uppercase tracking-[0.2em] text-crimson">Esclarecimentos</span>
                    <h2 class="font-display font-bold text-3xl sm:text-4xl text-obsidian mt-2 tracking-tight">Perguntas Frequentes</h2>
                    <p class="text-gray-600 text-base mt-3">Tudo o que pais e novos praticantes em Leiria precisam de saber antes de pisar o tatami pela primeira vez.</p>
                </div>

                <div class="mt-12 space-y-3.5">
                    <div v-for="(item, idx) in faqs" :key="idx" :data-open="openFaqIndex === idx" class="faq-item rounded-2xl border border-gray-200 bg-offwhite/60 overflow-hidden">
                        <button type="button" @click="toggleFaq(idx)" class="w-full px-6 py-5 text-left flex items-center justify-between gap-4 focus:outline-none cursor-pointer">
                            <span class="font-display font-bold text-base sm:text-lg text-obsidian">{{ item.q }}</span>
                            <span class="faq-icon w-8 h-8 rounded-lg bg-white border border-gray-200 flex items-center justify-center text-obsidian transition-transform duration-200 shrink-0">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                            </span>
                        </button>
                        <div class="faq-content">
                            <div class="faq-inner px-6 pb-5 text-sm sm:text-base text-gray-600 leading-relaxed" v-html="item.a"></div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- 7. CONTACT & BOOKING SECTION -->
        <section id="contactos" class="py-20 lg:py-28 bg-obsidian bg-arch-grid text-white relative overflow-hidden">
            <div class="absolute bottom-0 right-0 w-[450px] h-[450px] bg-crimson/10 rounded-full blur-[130px] pointer-events-none"></div>

            <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 items-start">
                    <div class="lg:col-span-5 space-y-6">
                        <span class="text-xs font-bold uppercase tracking-[0.2em] text-crimson">Dê o Primeiro Passo</span>
                        <h2 class="font-display font-bold text-3xl sm:text-4xl text-white tracking-tight">Agende a sua Aula Experimental em Leiria.</h2>
                        <p class="text-gray-300 text-base leading-relaxed">Preencha o formulário ou fale diretamente connosco via WhatsApp. Indicamos-lhe a turma e o polo em Leiria mais adequados à sua idade e disponibilidade.</p>

                        <div class="space-y-4 pt-2">
                            <a href="https://wa.me/351917271029?text=Ol%C3%A1!%20Gostaria%20de%20agendar%20uma%20aula%20experimental%20gratuita%20na%20K'astelo%20-%20Karat%C3%A9%20Leiria." target="_blank" rel="noopener noreferrer" class="flex items-center gap-4 p-4 rounded-2xl bg-slateCard hover:bg-white/10 border border-white/10 transition-all group">
                                <div class="w-12 h-12 rounded-xl bg-emerald-500/15 text-emerald-400 flex items-center justify-center shrink-0">
                                    <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 24 24"><path d="M12.031 6.172c-3.181 0-5.767 2.586-5.768 5.766-.001 1.298.38 2.27 1.019 3.287l-.582 2.128 2.182-.573c.978.58 1.911.928 3.145.929 3.178 0 5.767-2.587 5.768-5.766.001-3.187-2.575-5.77-5.764-5.771zm3.392 8.244c-.144.405-.837.774-1.17.824-.299.045-.677.063-1.092-.069-.252-.08-.575-.187-.988-.365-1.739-.751-2.874-2.502-2.961-2.617-.087-.116-.708-.94-.708-1.793s.448-1.273.607-1.446c.159-.173.346-.217.462-.217l.332.006c.106.005.249-.04.39.298.144.347.491 1.2.534 1.287.043.087.072.188.014.304-.058.116-.087.188-.173.289l-.26.304c-.087.086-.177.18-.076.354.101.174.449.741.964 1.201.662.591 1.221.774 1.394.86s.274.072.376-.043c.101-.116.433-.506.549-.68.116-.173.231-.145.39-.087s1.011.477 1.184.564.289.13.332.202c.045.072.045.419-.1.824z"/></svg>
                                </div>
                                <div>
                                    <p class="text-xs font-semibold uppercase tracking-wider text-emerald-400">Resposta Rápida</p>
                                    <p class="font-display font-bold text-base text-white">Contactar via WhatsApp</p>
                                    <p class="text-xs text-gray-400">Tire dúvidas ou marque diretamente</p>
                                </div>
                            </a>

                            <div class="flex items-center gap-4 p-4 rounded-2xl bg-slateCard border border-white/10">
                                <div class="w-12 h-12 rounded-xl bg-white/5 text-stoneGold flex items-center justify-center shrink-0">
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                                </div>
                                <div>
                                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-400">E-mail Institucional</p>
                                    <a href="mailto:geral@karateleiria.pt" class="font-display font-bold text-base text-white hover:text-crimson transition-colors">geral@karateleiria.pt</a>
                                    <p class="text-xs text-gray-400">Parcerias, escolas e informações gerais</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Inline Form -->
                    <div class="lg:col-span-7">
                        <div class="rounded-2xl bg-white text-obsidian p-6 sm:p-10 shadow-2xl">
                            <div v-if="!inlineSuccessSummary">
                                <div class="pb-6 border-b border-gray-100">
                                    <h3 class="font-display font-bold text-2xl text-obsidian">Pedido de Aula Experimental Gratuita</h3>
                                    <p class="text-sm text-gray-600 mt-1">Preencha os dados do praticante. Entraremos em contacto em menos de 24 horas.</p>
                                </div>

                                <form @submit.prevent="submitBooking('inline')" class="mt-6 space-y-5">
                                    <input type="text" v-model="inlineForm.website" class="hidden" tabindex="-1" autocomplete="off">

                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                                        <div>
                                            <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-2">Nome do Praticante *</label>
                                            <input type="text" v-model="inlineForm.name" required placeholder="Ex: Afonso Silva" class="w-full px-4 py-3 rounded-xl bg-offwhite border border-gray-200 text-obsidian text-sm focus:outline-none focus:border-obsidian focus:bg-white">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-2">Escalão / Idade *</label>
                                            <select v-model="inlineForm.ageGroup" required class="w-full px-4 py-3 rounded-xl bg-offwhite border border-gray-200 text-obsidian text-sm focus:outline-none focus:border-obsidian focus:bg-white">
                                                <option value="" disabled>Selecione o escalão</option>
                                                <option value="Karaté Infantil (4–6 anos)">Karaté Infantil (4–6 anos)</option>
                                                <option value="Karaté Jovem (7–13 anos)">Karaté Jovem (7–13 anos)</option>
                                                <option value="Adultos & Manutenção (+14 anos)">Adultos & Manutenção (+14 anos)</option>
                                                <option value="Squad de Competição">Squad de Competição (Kata / Kumite)</option>
                                            </select>
                                        </div>
                                    </div>

                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                                        <div>
                                            <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-2">Telemóvel / WhatsApp *</label>
                                            <input type="tel" v-model="inlineForm.phone" required placeholder="Ex: 912 345 678" class="w-full px-4 py-3 rounded-xl bg-offwhite border border-gray-200 text-obsidian text-sm focus:outline-none focus:border-obsidian focus:bg-white">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-2">Polo Preferencial em Leiria *</label>
                                            <select v-model="inlineForm.pole" required class="w-full px-4 py-3 rounded-xl bg-offwhite border border-gray-200 text-obsidian text-sm focus:outline-none focus:border-obsidian focus:bg-white">
                                                <option value="Leiria">Leiria Centro — Andrinos (4ª e 6ª)</option>
                                                <option value="Maceira">Maceira — Pocariça (2ª e 5ª)</option>
                                                <option value="Indiferente / Aconselhamento">Indiferente / Aconselhar melhor horário</option>
                                            </select>
                                        </div>
                                    </div>

                                    <div>
                                        <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-2">Observações (Opcional)</label>
                                        <textarea v-model="inlineForm.message" rows="3" placeholder="Já praticou karaté anteriormente? Alguma questão específica?" class="w-full px-4 py-3 rounded-xl bg-offwhite border border-gray-200 text-obsidian text-sm focus:outline-none focus:border-obsidian focus:bg-white"></textarea>
                                    </div>

                                    <button type="submit" :disabled="inlineSubmitting" class="w-full py-4 px-6 rounded-xl bg-crimson hover:bg-crimson-hover text-white font-semibold text-base transition-all shadow-lg shadow-crimson/20 flex items-center justify-center gap-2 cursor-pointer">
                                        <span>{{ inlineSubmitting ? 'A enviar pedido...' : 'Confirmar Pedido de Aula Experimental' }}</span>
                                    </button>
                                </form>
                            </div>

                            <div v-else class="py-8 text-center space-y-5">
                                <div class="w-16 h-16 rounded-2xl bg-emerald-100 text-emerald-700 flex items-center justify-center mx-auto">
                                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                </div>
                                <div>
                                    <span class="text-xs font-bold uppercase tracking-widest text-emerald-700">Pedido Registado</span>
                                    <h3 class="font-display font-bold text-2xl text-obsidian mt-1">Obrigado pelo seu contacto!</h3>
                                    <p class="text-sm sm:text-base text-gray-600 mt-2 max-w-md mx-auto" v-html="inlineSuccessSummary"></p>
                                </div>
                                <button type="button" @click="inlineSuccessSummary = ''" class="px-5 py-2.5 rounded-xl bg-offwhite hover:bg-gray-200 text-obsidian text-sm font-semibold cursor-pointer">
                                    Efetuar outro agendamento
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- 8. INSTITUTIONAL FOOTER -->
        <footer class="bg-obsidian text-gray-400 border-t border-white/10 pt-16 pb-12">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-12 gap-10 pb-12 border-b border-white/10">
                    <div class="lg:col-span-5 space-y-4">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 flex items-center justify-center">
                                <img :src="logoKastelo" alt="K'astelo" class="h-full w-full object-contain rounded-lg">
                            </div>
                            <div>
                                <span class="font-display font-bold text-lg tracking-wider text-white block leading-none">K'ASTELO</span>
                                <span class="text-[10px] font-semibold tracking-[0.22em] text-stoneGold uppercase">Karaté Leiria</span>
                            </div>
                        </div>
                        <p class="text-sm text-gray-400 max-w-sm leading-relaxed">Escola de Karaté Shotokan em Leiria. Formação desportiva, ética marcial e preparação competitiva para todas as idades.</p>
                        <div class="flex flex-wrap gap-2 pt-1">
                            <span class="px-2.5 py-1 rounded-md bg-white/5 border border-white/10 text-[11px] font-semibold text-gray-300">ANAM</span>
                            <a href="https://www.fnkp.pt/" target="_blank" rel="noopener noreferrer" class="px-2.5 py-1 rounded-md bg-white/5 border border-white/10 text-[11px] font-semibold text-gray-300 hover:text-white">FNK-P</a>
                            <span class="px-2.5 py-1 rounded-md bg-white/5 border border-white/10 text-[11px] font-semibold text-gray-300">Shotokan</span>
                        </div>
                    </div>

                    <div class="lg:col-span-3 space-y-3">
                        <h4 class="font-display font-bold text-sm uppercase tracking-wider text-white">Navegação</h4>
                        <ul class="space-y-2.5 text-sm">
                            <li><a href="#escola" class="hover:text-white">A Escola & Direção Técnica</a></li>
                            <li><a href="#modalidades" class="hover:text-white">Modalidades & Escalões</a></li>
                            <li><a href="#metodologia" class="hover:text-white">Metodologia de Ensino</a></li>
                            <li><a href="#horarios" class="hover:text-white">Locais de Treino & Horários</a></li>
                            <li><a href="#faq" class="hover:text-white">Perguntas Frequentes</a></li>
                        </ul>
                    </div>

                    <div class="lg:col-span-4 space-y-3">
                        <h4 class="font-display font-bold text-sm uppercase tracking-wider text-white">Contactos & Sede</h4>
                        <ul class="space-y-2.5 text-sm">
                            <li><span class="text-gray-500">Domínio:</span> <a href="https://karateleiria.pt" class="text-white font-medium hover:text-crimson">karateleiria.pt</a></li>
                            <li><span class="text-gray-500">E-mail:</span> <a href="mailto:geral@karateleiria.pt" class="text-white font-medium hover:text-crimson">geral@karateleiria.pt</a></li>
                            <li><span class="text-gray-500">Localidade:</span> <span class="text-gray-300">Leiria, Portugal</span></li>
                        </ul>
                        <div class="pt-2 flex flex-wrap gap-2">
                            <button type="button" @click="openTrialModal()" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white/5 hover:bg-crimson text-white border border-white/10 text-xs font-semibold transition-all cursor-pointer">
                                <span>Agendar Aula Experimental →</span>
                            </button>
                            <Link :href="page.props.auth?.user ? route('dashboard') : route('login')" class="inline-flex items-center px-4 py-2.5 rounded-xl bg-white/5 hover:bg-white/10 text-stoneGold border border-white/10 text-xs font-semibold transition-all">
                                {{ page.props.auth?.user ? 'Painel Dojo' : 'Área Técnica' }}
                            </Link>
                        </div>
                    </div>
                </div>

                <div class="pt-8 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-gray-500">
                    <p>© {{ new Date().getFullYear() }} K'astelo - Karaté Leiria (karateleiria.pt). Todos os direitos reservados.</p>
                    <p>Filiado na Federação Nacional de Karaté - Portugal (FNK-P) & ANAM.</p>
                </div>
            </div>
        </footer>

        <!-- MODAL: AGENDAR AULA EXPERIMENTAL -->
        <div v-if="trialModalOpen" @click.self="closeTrialModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-obsidian/80 backdrop-blur-sm">
            <div class="relative w-full max-w-lg rounded-2xl bg-white text-obsidian shadow-2xl border border-gray-200 overflow-hidden animate-fade-up">
                <div class="px-6 py-5 bg-obsidian text-white flex items-center justify-between">
                    <div>
                        <span class="text-[10px] font-bold uppercase tracking-[0.2em] text-stoneGold">Primeira Aula Gratuita</span>
                        <h3 class="font-display font-bold text-xl text-white mt-0.5">Agendar Aula Experimental</h3>
                    </div>
                    <button type="button" @click="closeTrialModal" class="p-2 rounded-xl text-gray-400 hover:text-white hover:bg-white/10 cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <div class="p-6 sm:p-7">
                    <form v-if="!modalSuccessSummary" @submit.prevent="submitBooking('modal')" class="space-y-4">
                        <input type="text" v-model="modalForm.website" class="hidden" tabindex="-1" autocomplete="off">
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1.5">Nome do Praticante *</label>
                            <input type="text" v-model="modalForm.name" required placeholder="Nome completo" class="w-full px-4 py-3 rounded-xl bg-offwhite border border-gray-200 text-obsidian text-sm">
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1.5">Escalão / Idade *</label>
                                <select v-model="modalForm.ageGroup" required class="w-full px-4 py-3 rounded-xl bg-offwhite border border-gray-200 text-obsidian text-sm">
                                    <option value="" disabled>Selecionar</option>
                                    <option value="Karaté Infantil (3–6 anos)">Infantil (3–6 anos)</option>
                                    <option value="Karaté Jovem (7–13 anos)">Jovem (7–13 anos)</option>
                                    <option value="Adultos & Manutenção (+14 anos)">Adultos (+14 anos)</option>
                                    <option value="Squad de Competição">Competição (Kata/Kumite)</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1.5">Telemóvel / WhatsApp *</label>
                                <input type="tel" v-model="modalForm.phone" required placeholder="910 000 000" class="w-full px-4 py-3 rounded-xl bg-offwhite border border-gray-200 text-obsidian text-sm">
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1.5">Polo em Leiria *</label>
                            <select v-model="modalForm.pole" required class="w-full px-4 py-3 rounded-xl bg-offwhite border border-gray-200 text-obsidian text-sm">
                                <option value="Leiria">Polo Leiria Centro — Andrinos (4ª e 6ª)</option>
                                <option value="Maceira">Polo Maceira — Pocariça (2ª e 5ª)</option>
                                <option value="Indiferente / Aconselhamento">Indiferente / Aconselhar horário</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1.5">Nota Adicional (Opcional)</label>
                            <input type="text" v-model="modalForm.message" placeholder="Ex: Preferência de horário ou experiência prévia" class="w-full px-4 py-3 rounded-xl bg-offwhite border border-gray-200 text-obsidian text-sm">
                        </div>
                        <button type="submit" :disabled="modalSubmitting" class="w-full py-3.5 px-6 rounded-xl bg-crimson hover:bg-crimson-hover text-white font-semibold text-sm transition-all shadow-lg shadow-crimson/20 cursor-pointer">
                            {{ modalSubmitting ? 'A enviar pedido...' : 'Reservar Aula Experimental Gratuita' }}
                        </button>
                    </form>

                    <div v-else class="py-6 text-center space-y-4">
                        <div class="w-14 h-14 rounded-2xl bg-emerald-100 text-emerald-700 flex items-center justify-center mx-auto">
                            <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                        </div>
                        <h4 class="font-display font-bold text-xl text-obsidian">Pedido Confirmado!</h4>
                        <p class="text-sm text-gray-600 leading-relaxed" v-html="modalSuccessSummary"></p>
                        <button type="button" @click="closeTrialModal" class="px-6 py-2.5 rounded-xl bg-obsidian text-white text-sm font-semibold cursor-pointer">Concluir</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
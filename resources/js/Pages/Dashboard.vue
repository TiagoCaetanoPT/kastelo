<script setup>
import { ref, computed, watch } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';
import { useToast } from '@/Composables/useToast';

import DojoHeader from '@/Components/Dojo/DojoHeader.vue';
import MinhaContaView from '@/Components/Dojo/MinhaContaView.vue';
import AlunoPortalView from '@/Components/Dojo/AlunoPortalView.vue';
import KpiStatsGrid from '@/Components/Dojo/KpiStatsGrid.vue';
import ChamadaTab from '@/Components/Dojo/ChamadaTab.vue';
import AlunosTab from '@/Components/Dojo/AlunosTab.vue';
import PlanosTab from '@/Components/Dojo/PlanosTab.vue';
import PedidosTab from '@/Components/Dojo/PedidosTab.vue';
import AlunoFormModal from '@/Components/Dojo/AlunoFormModal.vue';
import CrmDashboardView from '@/Components/Dojo/CrmDashboardView.vue';
import HistoricoChamadasTab from '@/Components/Dojo/HistoricoChamadasTab.vue';
import AssiduidadeAnalyticsTab from '@/Components/Dojo/AssiduidadeAnalyticsTab.vue';
import ParceriasGestaoModal from '@/Components/Dojo/ParceriasGestaoModal.vue';

const props = defineProps({
    role: String,
    utilizador: Object,
    alunos: Array,
    alunosInativos: Array,
    presencasDia: Object,
    sessoesMes: Number,
    planos: Array,
    sessoesTreino: Array,
    presencasHistorico: Array,
    pedidos: Array,
    eventos: Array,
    dataFiltro: String,
    whatsappGrupos: Array,
    polos: Array,
    graduacoes: Array,
    parcerias: { type: Array, default: () => [] },
    meuPerfil: Object,
});

const page = usePage();
const { toast } = useToast();

const roleNormalizado = computed(() => {
    return String(props.role || page.props.auth?.user?.role || '').trim().toLowerCase();
});

const canTech = computed(() => roleNormalizado.value === 'diretor' || roleNormalizado.value === 'treinador');
const canAdmin = computed(() => roleNormalizado.value === 'diretor' || roleNormalizado.value === 'administrativo');
const utilizadorAtual = computed(() => props.utilizador || page.props.auth?.user || {});

// Recupera o último modo do diretor guardado na sessão (ou 'crm' por defeito)
const modoDiretor = ref(sessionStorage.getItem('kastelo_modo_diretor') || 'crm');
watch(modoDiretor, (novoModo) => {
    sessionStorage.setItem('kastelo_modo_diretor', novoModo);
});

const roleLabel = computed(() => {
    if (roleNormalizado.value === 'diretor') return 'Direção Geral & Técnica';
    if (roleNormalizado.value === 'treinador') return 'Área Técnica • Treinador';
    if (roleNormalizado.value === 'administrativo') return 'Secretaria & Gestão Administrativa';
    return 'Portal do Praticante';
});

// Recupera o último separador técnico guardado na sessão
const tabPadrao = roleNormalizado.value === 'administrativo' ? 'alunos' : 'chamada';
const activeTab = ref(sessionStorage.getItem('kastelo_active_tab') || tabPadrao);
watch(activeTab, (novaTab) => {
    sessionStorage.setItem('kastelo_active_tab', novaTab);
});

const verMinhaConta = ref(false);
const modalAlunoAberto = ref(false);
const alunoEmEdicao = ref(null);
const modalParceriasAberto = ref(false);

function abrirModalAluno(aluno = null) {
    alunoEmEdicao.value = aluno;
    modalAlunoAberto.value = true;
}

const kpis = computed(() => {
    let totalPres = 0, totalReg = 0, pendentes = 0, valorPendente = 0, aptosExame = 0;

    (props.alunos || []).forEach(a => {
        totalPres += Number(a.presencas_count || 0);
        totalReg += Number(a.sessoes_registadas || 0);
        if (a.mensalidade_estado === 'Pendente') {
            pendentes++;
            valorPendente += parseFloat(a.mensalidade_final ?? a.mensalidade_valor ?? 0);
        }
        if (a.apto_exame) aptosExame++;
    });

    const taxa = totalReg > 0 ? Math.round((totalPres / totalReg) * 100) : 100;

    return {
        ativos: (props.alunos || []).length,
        inativos: (props.alunosInativos || []).length,
        taxa,
        pendentes,
        valorPendente: valorPendente.toFixed(2).replace('.', ','),
        aptosExame,
    };
});
</script>

<template>
    <Head :title="`${roleLabel} | K'astelo Karaté Leiria`" />

    <!-- NOTIFICAÇÃO FLUTUANTE GLOBAL -->
    <Transition
        enter-active-class="transform ease-out duration-300 transition"
        enter-from-class="translate-y-4 opacity-0 sm:translate-y-0 sm:translate-x-4"
        enter-to-class="translate-y-0 opacity-100 sm:translate-x-0"
        leave-active-class="transition ease-in duration-200"
        leave-from-class="opacity-100"
        leave-to-class="opacity-0"
    >
        <div
            v-if="toast.visivel"
            :class="toast.tipo === 'success' ? 'bg-obsidian border-emerald-500 text-white' : 'bg-crimson border-red-900 text-white'"
            class="fixed bottom-5 right-5 z-[100] max-w-sm w-full px-4 py-3.5 rounded-2xl shadow-2xl border-l-4 flex items-center justify-between gap-3"
        >
            <div class="flex items-center gap-2.5 text-xs sm:text-sm font-semibold">
                <span class="text-base">{{ toast.tipo === 'success' ? '✓' : '⚠' }}</span>
                <span>{{ toast.mensagem }}</span>
            </div>
            <button type="button" @click="toast.visivel = false" class="text-white/70 hover:text-white text-lg font-bold leading-none cursor-pointer">×</button>
        </div>
    </Transition>

    <div class="min-h-screen bg-offwhite text-obsidian font-sans antialiased">
        <DojoHeader
            :role="roleNormalizado"
            :role-label="roleLabel"
            :user-name="utilizadorAtual.name"
            :can-admin="canAdmin"
            :ver-minha-conta="verMinhaConta"
            @toggle-conta="verMinhaConta = !verMinhaConta"
        />

        <!-- BARRA DE ALTERNÂNCIA EXCLUSIVA PARA O DIRETOR -->
        <div v-if="roleNormalizado === 'diretor' && !verMinhaConta" class="bg-gray-100 border-b border-gray-200 px-4 sm:px-6 py-2">
            <div class="max-w-7xl mx-auto flex items-center justify-between">
                <span class="text-[11px] font-bold uppercase tracking-wider text-gray-500">
                    Modo de Visualização:
                </span>
                <div class="inline-flex rounded-xl bg-white p-1 border border-gray-200 shadow-2xs">
                    <button
                        type="button"
                        @click="modoDiretor = 'crm'"
                        :class="modoDiretor === 'crm' ? 'bg-obsidian text-white' : 'text-gray-600 hover:text-obsidian'"
                        class="px-3 py-1 rounded-lg text-xs font-bold transition cursor-pointer"
                    >
                        CRM & Secretaria
                    </button>
                    <button
                        type="button"
                        @click="modoDiretor = 'operacional'"
                        :class="modoDiretor === 'operacional' ? 'bg-obsidian text-white' : 'text-gray-600 hover:text-obsidian'"
                        class="px-3 py-1 rounded-lg text-xs font-bold transition cursor-pointer"
                    >
                        Treinos & Presenças
                    </button>
                </div>
            </div>
        </div>

        <!-- VISTA 0: A MINHA CONTA -->
        <MinhaContaView
            v-if="verMinhaConta"
            :role="roleNormalizado"
            :utilizador="utilizadorAtual"
            :meu-perfil="meuPerfil"
            @fechar="verMinhaConta = false"
        />

        <!-- VISTA 1: PORTAL DO ALUNO -->
        <AlunoPortalView
            v-else-if="roleNormalizado === 'aluno'"
            :meu-perfil="meuPerfil"
        />

        <!-- VISTA 2A: CRM & SECRETARIA (Diretor em modo CRM e Administrativo) -->
        <CrmDashboardView
            v-else-if="canAdmin && modoDiretor === 'crm'"
            :role="roleNormalizado"
            :alunos="alunos"
            :alunos-inativos="alunosInativos"
            :pedidos="pedidos"
            :eventos="eventos"
            :can-tech="canTech"
            :whatsapp-grupos="whatsappGrupos"
            :polos="polos"
            :graduacoes="graduacoes"
            :parcerias="parcerias"
            :presencas-historico="presencasHistorico"
            @novo-aluno="abrirModalAluno()"
            @editar-aluno="abrirModalAluno"
            @abrir-parcerias="modalParceriasAberto = true"
            @ir-operacional="modoDiretor = 'operacional'"
        />

        <!-- VISTA 2B: OPERAÇÃO TÉCNICA (Treinador & Diretor em modo Treinos/Presenças) -->
        <main v-else class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
            <KpiStatsGrid
                :role="roleNormalizado"
                :can-tech="canTech"
                :can-admin="canAdmin"
                :kpis="kpis"
                :sessoes-mes="sessoesMes"
                :total-pedidos="(pedidos || []).length"
            />

            <!-- NAVEGAÇÃO POR SEPARADORES -->
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-200 pb-3">
                <div class="flex flex-wrap gap-2">
                    <button
                        type="button"
                        v-if="canTech"
                        @click="activeTab = 'chamada'"
                        :class="activeTab === 'chamada' ? 'bg-obsidian text-white' : 'bg-white text-gray-600 border border-gray-200 hover:bg-gray-50'"
                        class="px-4 py-2 rounded-xl text-xs sm:text-sm font-display font-bold transition cursor-pointer"
                    >
                        Folha de Chamada
                    </button>

                    <button
                        type="button"
                        @click="activeTab = 'alunos'"
                        :class="activeTab === 'alunos' ? 'bg-obsidian text-white' : 'bg-white text-gray-600 border border-gray-200 hover:bg-gray-50'"
                        class="px-4 py-2 rounded-xl text-xs sm:text-sm font-display font-bold transition cursor-pointer"
                    >
                        {{ canAdmin ? 'Alunos, Ex-Alunos & Mensalidades' : 'Alunos Inscritos' }}
                    </button>

                    <button
                        type="button"
                        v-if="canTech"
                        @click="activeTab = 'planos'"
                        :class="activeTab === 'planos' ? 'bg-obsidian text-white' : 'bg-white text-gray-600 border border-gray-200 hover:bg-gray-50'"
                        class="px-4 py-2 rounded-xl text-xs sm:text-sm font-display font-bold transition cursor-pointer"
                    >
                        Planos de Treino
                    </button>

                    <button
                        type="button"
                        v-if="canTech"
                        @click="activeTab = 'historico'"
                        :class="activeTab === 'historico' ? 'bg-obsidian text-white' : 'bg-white text-gray-600 border border-gray-200 hover:bg-gray-50'"
                        class="px-4 py-2 rounded-xl text-xs sm:text-sm font-display font-bold transition cursor-pointer"
                    >
                        Histórico Chamadas
                    </button>

                    <button
                        type="button"
                        v-if="canTech"
                        @click="activeTab = 'assiduidade'"
                        :class="activeTab === 'assiduidade' ? 'bg-obsidian text-white' : 'bg-white text-gray-600 border border-gray-200 hover:bg-gray-50'"
                        class="px-4 py-2 rounded-xl text-xs sm:text-sm font-display font-bold transition cursor-pointer"
                    >
                        Métricas & Assiduidade
                    </button>

                    <button
                        type="button"
                        v-if="canAdmin"
                        @click="activeTab = 'pedidos'"
                        :class="activeTab === 'pedidos' ? 'bg-obsidian text-white' : 'bg-white text-gray-600 border border-gray-200 hover:bg-gray-50'"
                        class="px-4 py-2 rounded-xl text-xs sm:text-sm font-display font-bold transition cursor-pointer flex items-center gap-2"
                    >
                        <span>Aulas Experimentais</span>
                        <span v-if="(pedidos || []).length" class="px-2 py-0.5 rounded-full bg-crimson text-white text-[10px]">{{ pedidos.length }}</span>
                    </button>

                    <button
                        type="button"
                        v-if="canAdmin"
                        @click="modalParceriasAberto = true"
                        :class="modalParceriasAberto ? 'bg-obsidian text-white' : 'bg-white text-gray-600 border border-gray-200 hover:bg-gray-50'"
                        class="px-4 py-2 rounded-xl text-xs sm:text-sm font-display font-bold transition cursor-pointer flex items-center gap-2"
                    >
                        <span>Parcerias & Descontos</span>
                        <span class="px-1.5 py-0.5 rounded-md bg-amber-100 text-amber-900 text-[10px] font-bold">
                            {{ (parcerias || []).length }}
                        </span>
                    </button>
                </div>

                <button
                    type="button"
                    v-if="canAdmin"
                    @click="abrirModalAluno()"
                    class="px-4 py-2.5 rounded-xl bg-crimson hover:bg-crimson-hover text-white text-xs sm:text-sm font-display font-bold shadow-sm transition cursor-pointer"
                >
                    + Novo Praticante
                </button>
            </div>

            <!-- FOLHA DE CHAMADA (COM PLANO ESTRUTURADO) -->
            <ChamadaTab
                v-if="canTech && activeTab === 'chamada'"
                :alunos="alunos"
                :polos="polos"
                :presencas-dia="presencasDia"
                :data-filtro="dataFiltro"
                :planos="planos"
                :sessoes-treino="sessoesTreino"
            />

            <!-- HISTÓRICO DE CHAMADAS & PLANOS REALIZADOS -->
            <HistoricoChamadasTab
                v-else-if="canTech && activeTab === 'historico'"
                :alunos="alunos"
                :polos="polos"
                :planos="planos"
                :presencas-historico="presencasHistorico"
            />

            <!-- MÉTRICAS & ASSIDUIDADE (GRÁFICOS ANUAIS, MENSAIS E SEMANAIS) -->
            <AssiduidadeAnalyticsTab
                v-else-if="canTech && activeTab === 'assiduidade'"
                :alunos="alunos"
                :presencas-historico="presencasHistorico"
                :polos="polos"
            />

            <!-- ALUNOS -->
            <AlunosTab
                v-else-if="activeTab === 'alunos'"
                :role="roleNormalizado"
                :can-admin="canAdmin"
                :alunos="alunos"
                :alunos-inativos="alunosInativos"
                @editar-aluno="abrirModalAluno"
            />

            <!-- PLANOS DE TREINO ESTRUTURADOS -->
            <PlanosTab
                v-else-if="canTech && activeTab === 'planos'"
                :planos="planos"
            />

            <!-- PEDIDOS EXPERIMENTAIS -->
            <PedidosTab
                v-else-if="canAdmin && activeTab === 'pedidos'"
                :pedidos="pedidos"
            />
        </main>

        <!-- MODAL DE GESTÃO DE PARCERIAS & DESCONTOS (DISPONÍVEL EM CRM E OPERACIONAL) -->
        <ParceriasGestaoModal
            v-if="canAdmin"
            :aberto="modalParceriasAberto"
            :parcerias="parcerias"
            @fechar="modalParceriasAberto = false"
        />

        <AlunoFormModal
            :aberto="modalAlunoAberto"
            :aluno="alunoEmEdicao"
            :can-admin="canAdmin"
            :can-tech="canTech"
            :polos="polos"
            :graduacoes="graduacoes"
            :parcerias="parcerias"
            @fechar="modalAlunoAberto = false"
        />
    </div>
</template>
<script setup>
import { ref, computed, watch } from 'vue';
import { useCrmMetrics } from '@/Composables/useCrmMetrics';
import CrmSidebar from './Crm/CrmSidebar.vue';
import CrmOverviewTab from './Crm/CrmOverviewTab.vue';
import CrmLeadsTab from './Crm/CrmLeadsTab.vue';
import CrmPraticantesTab from './Crm/CrmPraticantesTab.vue';
import CrmFinanceiroTab from './Crm/CrmFinanceiroTab.vue';
import CrmInativosTab from './Crm/CrmInativosTab.vue';
import CrmAlunoDrawer from './CrmAlunoDrawer.vue';
import WhatsappGruposTab from './WhatsappGruposTab.vue';
import PolosTab from './PolosTab.vue';
import GraduacoesTab from './GraduacoesTab.vue';
import AssiduidadeAnalyticsTab from './AssiduidadeAnalyticsTab.vue';
import CrmEventosTab from './CrmEventosTab.vue';

const props = defineProps({
    role: String,
    alunos: { type: Array, default: () => [] },
    alunosInativos: { type: Array, default: () => [] },
    pedidos: { type: Array, default: () => [] },
    canTech: Boolean,
    whatsappGrupos: { type: Array, default: () => [] },
    polos: { type: Array, default: () => [] },
    graduacoes: { type: Array, default: () => [] },
    parcerias: { type: Array, default: () => [] },
    presencasHistorico: { type: Array, default: () => [] },
    eventos: { type: Array, default: () => [] },
});

const canAdmin = computed(() => ['diretor', 'administrativo'].includes(props.role));

defineEmits(['novo-aluno', 'editar-aluno', 'abrir-parcerias', 'ir-operacional']);

const secoesValidas = [
    'overview',
    'leads',
    'praticantes',
    'financeiro',
    'eventos',
    'inativos',
    'assiduidade',
    'whatsapp',
    'polos',
    'graduacoes',
];
const secaoGuardada = sessionStorage.getItem('kastelo_crm_secao');
const secaoAtiva = ref(secoesValidas.includes(secaoGuardada) ? secaoGuardada : 'overview');

watch(secaoAtiva, (val) => sessionStorage.setItem('kastelo_crm_secao', val));

const alunoSelecionadoId = ref(null);
const { kpis, alunosPendentes, alunosSeguroAlerta, alunosTurmaErrada } = useCrmMetrics(props);

const alunoDrawer = computed(() => {
    if (!alunoSelecionadoId.value) return null;
    return props.alunos.find((a) => a.id === alunoSelecionadoId.value)
        || props.alunosInativos.find((a) => a.id === alunoSelecionadoId.value)
        || null;
});
</script>

<template>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 py-6">
        <div class="flex flex-col lg:flex-row gap-6">
            <CrmSidebar
                :secao-ativa="secaoAtiva"
                :kpis="kpis"
                :polos-count="polos.length"
                :graduacoes-count="graduacoes.length"
                :parcerias-count="parcerias.length"
                :can-tech="canTech"
                @mudar-secao="secaoAtiva = $event"
                @novo-aluno="$emit('novo-aluno')"
                @abrir-parcerias="$emit('abrir-parcerias')"
                @ir-operacional="$emit('ir-operacional')"
            />

            <div class="flex-1 min-w-0 space-y-6">
                <CrmOverviewTab
                    v-if="secaoAtiva === 'overview'"
                    :kpis="kpis"
                    :pedidos="pedidos"
                    :alunos-seguro-alerta="alunosSeguroAlerta"
                    :alunos-pendentes="alunosPendentes"
                    :alunos-turma-errada="alunosTurmaErrada"
                    @mudar-secao="secaoAtiva = $event"
                    @abrir-aluno="alunoSelecionadoId = $event"
                />

                <CrmLeadsTab
                    v-else-if="secaoAtiva === 'leads'"
                    :pedidos="pedidos"
                />

                <CrmPraticantesTab
                    v-else-if="secaoAtiva === 'praticantes'"
                    :alunos="alunos"
                    :polos="polos"
                    @novo-aluno="$emit('novo-aluno')"
                    @editar-aluno="$emit('editar-aluno', $event)"
                    @abrir-aluno="alunoSelecionadoId = $event"
                    @aluno-desativado="alunoSelecionadoId = alunoSelecionadoId === $event ? null : alunoSelecionadoId"
                />

                <CrmFinanceiroTab
                    v-else-if="secaoAtiva === 'financeiro'"
                    :alunos="alunos"
                    :polos="polos"
                    :parcerias="parcerias"
                    :kpis="kpis"
                    @abrir-aluno="alunoSelecionadoId = $event"
                />

                <CrmEventosTab
                    v-else-if="secaoAtiva === 'eventos'"
                    :eventos="eventos"
                    :alunos="alunos"
                    :can-tech="canTech"
                />

                <CrmInativosTab
                    v-else-if="secaoAtiva === 'inativos'"
                    :alunos-inativos="alunosInativos"
                    :polos="polos"
                    @abrir-aluno="alunoSelecionadoId = $event"
                />

                <AssiduidadeAnalyticsTab
                    v-else-if="secaoAtiva === 'assiduidade'"
                    :alunos="alunos"
                    :presencas-historico="presencasHistorico"
                    :polos="polos"
                />

                <WhatsappGruposTab
                    v-else-if="secaoAtiva === 'whatsapp'"
                    :alunos="alunos"
                    :alunos-inativos="alunosInativos"
                    :grupos="whatsappGrupos"
                />

                <PolosTab
                    v-else-if="secaoAtiva === 'polos'"
                    :polos="polos"
                    :alunos="alunos"
                />

                <GraduacoesTab
                    v-else-if="secaoAtiva === 'graduacoes'"
                    :graduacoes="graduacoes"
                    :alunos="alunos"
                />
            </div>
        </div>

        <CrmAlunoDrawer
            :aluno="alunoDrawer"
            :can-admin="canAdmin"
            :can-tech="canTech"
            :polos="polos"
            :graduacoes="graduacoes"
            @fechar="alunoSelecionadoId = null"
            @editar="(al) => { alunoSelecionadoId = null; $emit('editar-aluno', al); }"
        />
    </div>
</template>
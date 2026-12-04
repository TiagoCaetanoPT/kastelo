<script setup>
import { ref, computed, watch } from 'vue';
import { useCrmMetrics } from '@/Composables/useCrmMetrics';
import { usePage } from '@inertiajs/vue3';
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

const page = usePage();
const userId = computed(() => page.props.auth?.user?.id ?? null);

const props = defineProps({
    role: String,
    alunos: { type: Array, default: () => [] },
    alunosInativos: { type: Array, default: () => [] },
    pedidos: { type: Array, default: () => [] },
    canTech: Boolean,
    whatsappGrupos: { type: Array, default: () => [] },
    polos: { type: Array, default: () => [] },
    graduacoes: { type: Array, default: () => [] },
});

defineEmits(['novo-aluno', 'editar-aluno', 'ir-operacional']);

const secoesValidas = ['overview', 'leads', 'praticantes', 'financeiro', 'inativos', 'whatsapp', 'polos', 'graduacoes'];
const secaoGuardada = sessionStorage.getItem('kastelo_crm_secao');
const secaoAtiva = ref(secoesValidas.includes(secaoGuardada) ? secaoGuardada : 'overview');

watch(secaoAtiva, (val) => sessionStorage.setItem('kastelo_crm_secao', val));

const alunoSelecionadoId = ref(null);
const { kpis, alunosPendentes, alunosSeguroAlerta } = useCrmMetrics(props);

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
            <CrmSidebar :secao-ativa="secaoAtiva" :kpis="kpis" :polos-count="polos.length"
                :graduacoes-count="graduacoes.length" :can-tech="canTech" :user-id="userId" :role="role"
                @mudar-secao="secaoAtiva = $event" @novo-aluno="$emit('novo-aluno')"
                @ir-operacional="$emit('ir-operacional')" />

            <div class="flex-1 min-w-0 space-y-6">
                <CrmOverviewTab v-if="secaoAtiva === 'overview'" :kpis="kpis" :pedidos="pedidos"
                    :alunos-seguro-alerta="alunosSeguroAlerta" :alunos-pendentes="alunosPendentes"
                    @mudar-secao="secaoAtiva = $event" @abrir-aluno="alunoSelecionadoId = $event" />

                <CrmLeadsTab v-else-if="secaoAtiva === 'leads'" :pedidos="pedidos" />

                <CrmPraticantesTab v-else-if="secaoAtiva === 'praticantes'" :alunos="alunos" :polos="polos"
                    @novo-aluno="$emit('novo-aluno')" @editar-aluno="$emit('editar-aluno', $event)"
                    @abrir-aluno="alunoSelecionadoId = $event"
                    @aluno-desativado="alunoSelecionadoId = alunoSelecionadoId === $event ? null : alunoSelecionadoId" />

                <CrmFinanceiroTab v-else-if="secaoAtiva === 'financeiro'" :alunos="alunos" :polos="polos" :kpis="kpis"
                    @abrir-aluno="alunoSelecionadoId = $event" />

                <CrmInativosTab v-else-if="secaoAtiva === 'inativos'" :alunos-inativos="alunosInativos" :polos="polos"
                    @abrir-aluno="alunoSelecionadoId = $event" />

                <WhatsappGruposTab v-else-if="secaoAtiva === 'whatsapp'" :alunos="alunos"
                    :alunos-inativos="alunosInativos" :grupos="whatsappGrupos" />

                <PolosTab v-else-if="secaoAtiva === 'polos'" :polos="polos" :alunos="alunos" />

                <GraduacoesTab v-else-if="secaoAtiva === 'graduacoes'" :graduacoes="graduacoes" :alunos="alunos" />
            </div>
        </div>

        
        <CrmAlunoDrawer v-if="alunoSelecionadoId" :aluno="alunoDrawer"
            :can-admin="['diretor', 'administrativo'].includes(role)" :can-tech="canTech" :polos="polos"
            :graduacoes="graduacoes" @fechar="alunoSelecionadoId = null"
            @editar="(al) => { alunoSelecionadoId = null; $emit('editar-aluno', al); }" />
    </div>
</template>
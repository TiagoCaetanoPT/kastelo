import { computed } from 'vue';

export function useCrmMetrics(props) {
    const kpis = computed(() => {
        const ativos = props.alunos || [];
        const pagantes = ativos.filter((a) => !a.isento_mensalidade);
        const pagos = pagantes.filter((a) => a.mensalidade_estado === 'Pago');
        const pendentes = pagantes.filter((a) => a.mensalidade_estado === 'Pendente');
        const segurosAlerta = ativos.filter((a) => a.seguro_estado !== 'Ativo');

        const receitaPrevista = pagantes.reduce((acc, a) => acc + Number(a.mensalidade_valor || 0), 0);
        const receitaCobrada = pagos.reduce((acc, a) => acc + Number(a.mensalidade_valor || 0), 0);
        const receitaPendente = pendentes.reduce((acc, a) => acc + Number(a.divida_acumulada || 0), 0);

        return {
            totalAtivos: ativos.length,
            totalLeads: (props.pedidos || []).length,
            totalInativos: (props.alunosInativos || []).length,
            pagosCount: pagos.length,
            pendentesCount: pendentes.length,
            segurosAlertaCount: segurosAlerta.length,
            receitaPrevista,
            receitaCobrada,
            receitaPendente,
            taxaCobranca: receitaPrevista > 0 ? Math.round((receitaCobrada / receitaPrevista) * 100) : 100,
        };
    });

    const alunosPendentes = computed(() =>
        (props.alunos || []).filter((a) => !a.isento_mensalidade && a.mensalidade_estado === 'Pendente')
    );

    const alunosSeguroAlerta = computed(() =>
        (props.alunos || []).filter((a) => a.seguro_estado !== 'Ativo')
    );

    return { kpis, alunosPendentes, alunosSeguroAlerta };
}
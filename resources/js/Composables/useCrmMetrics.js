import { computed } from 'vue';

function calcularIdade(dataNascimento) {
    if (!dataNascimento) return null;
    const nasc = new Date(dataNascimento);
    if (Number.isNaN(nasc.getTime())) return null;

    const hoje = new Date();
    let idade = hoje.getFullYear() - nasc.getFullYear();
    const m = hoje.getMonth() - nasc.getMonth();
    if (m < 0 || (m === 0 && hoje.getDate() < nasc.getDate())) {
        idade--;
    }
    return idade;
}

function verificarEscalaoIncompativel(aluno) {
    const idade = calcularIdade(aluno.data_nascimento);
    const escalao = String(aluno.escalao || '').trim();
    if (idade === null || !escalao) return null;

    const escLower = escalao.toLowerCase();

    // Ignorar turmas transversais (ex.: Squad de Competição)
    if (escLower.includes('competi') || escLower.includes('squad')) {
        return null;
    }

    // 1. Tenta extrair intervalo explícito do nome do escalão (ex: "3-6", "3–6", "7-13", "7 a 13")
    const matchIntervalo = escLower.match(/(\d{1,2})\s*[-–a]\s*(\d{1,2})/);
    if (matchIntervalo) {
        const min = Number(matchIntervalo[1]);
        const max = Number(matchIntervalo[2]);
        if (idade < min || idade > max) {
            return {
                idade,
                escalaoAtual: escalao,
                motivo: `Tem ${idade} anos, mas está em "${escalao}" (${min}–${max} anos)`,
            };
        }
        return null;
    }

    // 2. Tenta extrair idade mínima explícita (ex: "+14", "14+")
    const matchMinimo = escLower.match(/\+?(\d{1,2})\+?/);
    if (escLower.includes('adulto') || escLower.includes('+')) {
        const min = matchMinimo ? Number(matchMinimo[1]) : 14;
        if (idade < min) {
            return {
                idade,
                escalaoAtual: escalao,
                motivo: `Tem ${idade} anos, mas está em "${escalao}" (+${min} anos)`,
            };
        }
        return null;
    }

    // 3. Fallback por palavras-chave caso o nome do escalão não tenha números
    if (escLower.includes('infantil') && (idade < 3 || idade > 6)) {
        return {
            idade,
            escalaoAtual: escalao,
            motivo: `Tem ${idade} anos, fora da faixa Infantil (3–6 anos)`,
        };
    }

    if (escLower.includes('jovem') && (idade < 7 || idade > 13)) {
        return {
            idade,
            escalaoAtual: escalao,
            motivo: `Tem ${idade} anos, fora da faixa Jovem (7–13 anos)`,
        };
    }

    return null;
}

export function useCrmMetrics(props) {
    const alunosTurmaErrada = computed(() => {
        return (props.alunos || [])
            .map((a) => {
                const alerta = verificarEscalaoIncompativel(a);
                return alerta ? { ...a, alerta_turma: alerta } : null;
            })
            .filter(Boolean);
    });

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
            turmasErradasCount: alunosTurmaErrada.value.length,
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

    return { kpis, alunosPendentes, alunosSeguroAlerta, alunosTurmaErrada };
}
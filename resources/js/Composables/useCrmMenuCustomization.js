import { ref, computed, watch } from 'vue';

const ITENS_MENU_PADRAO = [
    { id: 'overview', label: 'Visão Geral & KPIs', badgeType: null },
    { id: 'leads', label: 'Pipeline de Leads', badgeType: 'leads' },
    { id: 'praticantes', label: 'Praticantes (360º)', badgeType: 'ativos' },
    { id: 'financeiro', label: 'Cobranças & Quotas', badgeType: 'pendentes' },
    { id: 'eventos', label: 'Competições & Estágios', badgeType: null },
    { id: 'inativos', label: 'Arquivo Ex-Alunos', badgeType: 'inativos' },
    { id: 'whatsapp', label: 'Grupos WhatsApp', badgeType: null },
    { id: 'polos', label: 'Locais de Treino', badgeType: 'polos' },
    { id: 'graduacoes', label: 'Graduações', badgeType: 'graduacoes' },
    { id: 'assiduidade', label: 'Métricas & Assiduidade', badgeType: null },
];

export function useCrmMenuCustomization(userId, role = 'admin') {
    const chaveStorage = computed(() => `kastelo_crm_menu_${userId || role || 'default'}`);

    const ordemIds = ref(ITENS_MENU_PADRAO.map((i) => i.id));
    const fixadosTopo = ref(['praticantes', 'financeiro']);
    const modoPersonalizar = ref(false);

    function carregarPreferencias() {
        const idsPadrao = ITENS_MENU_PADRAO.map((i) => i.id);
        try {
            const raw = localStorage.getItem(chaveStorage.value);
            if (!raw) {
                ordemIds.value = [...idsPadrao];
                fixadosTopo.value = ['praticantes', 'financeiro'];
                return;
            }
            const parsed = JSON.parse(raw);
            const guardados = Array.isArray(parsed.ordem) ? parsed.ordem : [];
            const validos = guardados.filter((id) => idsPadrao.includes(id));
            const emFalta = idsPadrao.filter((id) => !validos.includes(id));
            ordemIds.value = [...validos, ...emFalta];

            fixadosTopo.value = Array.isArray(parsed.fixados)
                ? parsed.fixados.filter((id) => idsPadrao.includes(id))
                : [];
        } catch {
            ordemIds.value = [...idsPadrao];
            fixadosTopo.value = ['praticantes', 'financeiro'];
        }
    }

    function guardarPreferencias() {
        try {
            localStorage.setItem(
                chaveStorage.value,
                JSON.stringify({
                    ordem: ordemIds.value,
                    fixados: fixadosTopo.value,
                })
            );
        } catch {
            // Ignora falhas de armazenamento (ex.: modo privado restrito)
        }
    }

    watch(chaveStorage, carregarPreferencias, { immediate: true });
    watch([ordemIds, fixadosTopo], guardarPreferencias, { deep: true });

    const itensOrdenados = computed(() => {
        const mapa = new Map(ITENS_MENU_PADRAO.map((item) => [item.id, item]));
        return ordemIds.value
            .map((id) => mapa.get(id))
            .filter(Boolean);
    });

    const itensFixadosTopo = computed(() =>
        itensOrdenados.value.filter((item) => fixadosTopo.value.includes(item.id))
    );

    const itensRestantes = computed(() =>
        itensOrdenados.value.filter((item) => !fixadosTopo.value.includes(item.id))
    );

    function moverItem(id, direcao) {
        const idx = ordemIds.value.indexOf(id);
        if (idx === -1) return;
        const novoIdx = direcao === 'up' ? idx - 1 : idx + 1;
        if (novoIdx < 0 || novoIdx >= ordemIds.value.length) return;

        const copia = [...ordemIds.value];
        const [movido] = copia.splice(idx, 1);
        copia.splice(novoIdx, 0, movido);
        ordemIds.value = copia;
    }

    function alternarFixadoTopo(id) {
        if (fixadosTopo.value.includes(id)) {
            fixadosTopo.value = fixadosTopo.value.filter((x) => x !== id);
        } else {
            fixadosTopo.value = [...fixadosTopo.value, id];
        }
    }

    function reporPadrao() {
        ordemIds.value = ITENS_MENU_PADRAO.map((i) => i.id);
        fixadosTopo.value = ['praticantes', 'financeiro'];
    }

    return {
        modoPersonalizar,
        itensOrdenados,
        itensFixadosTopo,
        itensRestantes,
        moverItem,
        alternarFixadoTopo,
        reporPadrao,
    };
}
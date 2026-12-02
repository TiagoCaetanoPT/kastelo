export function useDojoHelpers() {
    function whatsappUrl(telefone, nome = '') {
        const limpo = (telefone || '').replace(/\D/g, '');
        const numero = limpo.length === 9 ? '351' + limpo : limpo;
        const msg = nome
            ? encodeURIComponent(`Olá ${nome}! Daqui fala a equipa da K'astelo - Karaté Leiria.`)
            : '';
        return `https://wa.me/${numero}${msg ? '?text=' + msg : ''}`;
    }

    return { whatsappUrl };
}
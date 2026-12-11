<x-mail::message>
<div style="text-align: center; padding-bottom: 16px; margin-bottom: 20px; border-bottom: 1px solid #e5e7eb;">
    <div style="font-size: 11px; font-weight: 700; letter-spacing: 0.14em; text-transform: uppercase; color: #b89f72; margin-bottom: 6px;">
        {{ config('faturacao.emissor.nome', config('app.name')) }}
    </div>
    <h1 style="margin: 0; font-size: 22px; font-weight: 700; color: #0f1115; letter-spacing: -0.01em;">
        Pagamento Confirmado
    </h1>
    <p style="margin: 6px 0 0 0; font-size: 13px; color: #6b7280;">
        Comprovativo & Recibo — Quota {{ $periodo }}
    </p>
</div>

Olá **{{ $aluno?->nome ?? 'Praticante' }}**,

É com gosto que confirmamos a boa receção do pagamento referente à mensalidade de **{{ $periodo }}**. A tua ficha encontra-se atualizada e o respetivo recibo segue anexo a este e-mail.

<x-mail::table>
| Detalhe | Informação |
| :--- | :--- |
| **Período** | {{ $periodo }} |
| **Nº de Recibo** | {{ $pagamento->numero_recibo ?? 'Em processamento' }} |
| **Valor Liquidado** | **{{ number_format((float) $pagamento->valor, 2, ',', ' ') }} €** |
| **Método de Pagamento** | {{ $pagamento->metodo_pagamento ?? 'Regularizado' }} |
| **Data de Confirmação** | {{ optional($pagamento->pago_em ?? now())->format('d/m/Y · H:i') }} |
</x-mail::table>

@if($pagamento->recibo_simulado)
<div style="margin: 18px 0; padding: 12px 16px; border-radius: 8px; background-color: #fffbeb; border-left: 4px solid #b89f72; color: #78350f; font-size: 12px; line-height: 1.5;">
    <strong>Modo de Simulação:</strong> Este recibo foi gerado em ambiente de simulação para testes internos. Quando a integração com o Moloni estiver ativa, este documento passará a ser emitido como recibo oficial.
</div>
@endif

@if(route('dashboard', [], false))
<x-mail::button :url="route('dashboard')" color="primary">
Abrir Portal do Praticante
</x-mail::button>
@endif

Podes consultar ou descarregar os teus recibos a qualquer momento na área de **Presenças & Quotas** do portal. Caso tenhas alguma dúvida, fala connosco através dos canais habituais do dojo.

Com os melhores cumprimentos,

**{{ config('faturacao.emissor.nome', config('app.name')) }}**
</x-mail::message>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title>Recibo {{ $numero_recibo }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #111827; margin: 32px; }
        .topo { display: flex; justify-content: space-between; border-bottom: 2px solid #111827; padding-bottom: 14px; margin-bottom: 20px; }
        .badge { display: inline-block; background: #fef3c7; color: #92400e; border: 1px solid #f59e0b; padding: 4px 10px; font-size: 10px; font-weight: bold; border-radius: 4px; }
        .caixa { border: 1px solid #e5e7eb; border-radius: 6px; padding: 12px 16px; margin-bottom: 18px; background: #f9fafb; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #e5e7eb; padding: 10px; text-align: left; }
        th { background: #111827; color: #ffffff; font-size: 11px; }
        .total { font-size: 15px; font-weight: bold; text-align: right; margin-top: 16px; }
        .rodape { margin-top: 28px; font-size: 10px; color: #6b7280; border-top: 1px solid #e5e7eb; padding-top: 10px; }
    </style>
</head>
<body>
    <div class="topo">
        <div>
            <h2 style="margin: 0 0 4px 0;">{{ $emissor['nome'] }}</h2>
            <div>{{ $emissor['morada'] }}</div>
            @if(!empty($emissor['nif']))
                <div>NIF: {{ $emissor['nif'] }}</div>
            @endif
        </div>
        <div style="text-align: right;">
            <div class="badge">DOCUMENTO SIMULADO (PRÉ-MOLONI)</div>
            <h3 style="margin: 8px 0 2px 0;">Recibo {{ $numero_recibo }}</h3>
            <div>Data: {{ $emitido_em->format('d/m/Y H:i') }}</div>
        </div>
    </div>

    <div class="caixa">
        <strong>Dados de Faturação</strong><br>
        Nome: {{ $cliente['nome'] }}<br>
        NIF: {{ $cliente['nif'] }}<br>
        @if(!empty($cliente['morada']) || !empty($cliente['codigo_postal']) || !empty($cliente['localidade']))
            Morada: {{ $cliente['morada'] }} {{ $cliente['codigo_postal'] }} {{ $cliente['localidade'] }}
        @endif
    </div>

    <table>
        <thead>
            <tr>
                <th>Descrição</th>
                <th>Período</th>
                <th>Método</th>
                <th style="text-align: right;">Valor</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Quota Mensal — {{ $aluno?->poloRelacao?->nome ?? $aluno?->polo ?? 'Dojo' }}</td>
                <td>{{ sprintf('%02d/%04d', $pagamento->mes, $pagamento->ano) }}</td>
                <td>{{ $pagamento->metodo_pagamento ?? 'Regularizado' }}</td>
                <td style="text-align: right;">{{ number_format((float) $pagamento->valor, 2, ',', ' ') }} €</td>
            </tr>
        </tbody>
    </table>

    <div class="total">
        Total Pago: {{ number_format((float) $pagamento->valor, 2, ',', ' ') }} €
    </div>

    <div class="rodape">
        {{ $emissor['mencao_iva'] }}<br>
        Recibo emitido em modo de simulação para testes internos. Quando a integração com a API do Moloni for ativada, os documentos fiscais passarão a ser emitidos e comunicados através do Moloni.
    </div>
</body>
</html>
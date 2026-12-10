@php
    $logoPath = resource_path('images/logo_kastelo_bg_black.png');
    $logoBase64 = file_exists($logoPath)
        ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath))
        : null;

    $corCinto = $exame->graduacao->cor_hex ?? '#B89F72';
@endphp
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title>Diploma de Graduação — {{ $aluno->nome }}</title>
    <style>
        @page {
            margin: 0;
        }
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        html, body {
            width: 297mm;
            height: 210mm;
            margin: 0;
            padding: 7mm;
            background-color: #FCFBF8;
            font-family: 'DejaVu Serif', Georgia, serif;
            color: #0F1115;
        }

        /* Moldura Externa (297 - 14 = 283mm | 210 - 14 = 196mm) */
        .frame-outer {
            width: 283mm;
            height: 196mm;
            border: 7px solid #0F1115;
            padding: 3mm;
            background-color: #FCFBF8;
        }

        /* Moldura Interna Dourada (283 - 14 - 6 = 263mm | 196 - 14 - 6 = 176mm) */
        .frame-inner {
            width: 263mm;
            height: 176mm;
            border: 2px solid #B89F72;
            padding: 6mm 14mm 5mm;
            position: relative;
        }

        /* Marca d'Água Central */
        .watermark {
            position: absolute;
            top: 36mm;
            left: 50%;
            margin-left: -42mm;
            width: 84mm;
            opacity: 0.045;
            z-index: 0;
        }

        /* Tabela Mestre que garante que nada sai da página */
        .layout-table {
            width: 100%;
            height: 162mm;
            border-collapse: collapse;
            position: relative;
            z-index: 1;
        }

        .top-cell {
            text-align: center;
            vertical-align: top;
        }

        .bottom-cell {
            vertical-align: bottom;
            padding-top: 4mm;
        }

        /* Cabeçalho Institucional */
        .logo-box {
            display: inline-block;
            background-color: #0F1115;
            padding: 5px 14px;
            border-radius: 6px;
            border: 1px solid #B89F72;
            margin-bottom: 4px;
        }
        .logo-box img {
            height: 32px;
            vertical-align: middle;
        }
        .school-name {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 9px;
            font-weight: bold;
            letter-spacing: 3.5px;
            text-transform: uppercase;
            color: #9A7F52;
            margin-top: 2px;
        }
        .diploma-title {
            font-size: 29px;
            font-weight: bold;
            letter-spacing: 3px;
            text-transform: uppercase;
            color: #0F1115;
            margin-top: 3px;
        }
        .diploma-subtitle {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 8.5px;
            letter-spacing: 2.5px;
            text-transform: uppercase;
            color: #6B7280;
            margin-top: 2px;
        }
        .ornament-line {
            width: 130px;
            height: 2px;
            background-color: #B89F72;
            margin: 8px auto 10px;
        }

        /* Corpo do Texto */
        .certify-intro {
            font-size: 13px;
            color: #4B5563;
            font-style: italic;
        }
        .student-name {
            font-size: 26px;
            font-weight: bold;
            color: #0F1115;
            margin: 6px auto 8px;
            padding: 2px 28px 4px;
            border-bottom: 1.5px solid #B89F72;
            display: inline-block;
        }
        .certify-body {
            font-size: 12.5px;
            color: #374151;
            line-height: 1.55;
            width: 205mm;
            margin: 0 auto;
        }

        /* Placa da Graduação / Cinto */
        .grade-wrapper {
            margin-top: 10px;
        }
        .grade-card {
            display: inline-block;
            background-color: #0F1115;
            color: #FFFFFF;
            padding: 7px 26px;
            border-radius: 4px;
            border-top: 1px solid #B89F72;
            border-bottom: 1px solid #B89F72;
            border-left: 14px solid {{ $corCinto }};
            border-right: 14px solid {{ $corCinto }};
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 15px;
            font-weight: bold;
            letter-spacing: 1.5px;
            text-transform: uppercase;
        }
        .merit-ribbon {
            display: block;
            margin-top: 4px;
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 9px;
            font-weight: bold;
            letter-spacing: 2px;
            text-transform: uppercase;
            color: #C81E1E;
        }

        /* Rodapé & Assinaturas dentro do fluxo */
        .footer-table {
            width: 100%;
            border-collapse: collapse;
            font-family: 'DejaVu Sans', sans-serif;
        }
        .meta-cell {
            width: 37%;
            text-align: left;
            vertical-align: bottom;
            font-size: 9.5px;
            color: #374151;
            line-height: 1.5;
        }
        .seal-cell {
            width: 26%;
            text-align: center;
            vertical-align: bottom;
        }
        .hanko-seal {
            display: inline-block;
            border: 2px solid #C81E1E;
            color: #C81E1E;
            padding: 5px 9px;
            font-family: 'DejaVu Serif', serif;
            font-size: 8.5px;
            font-weight: bold;
            letter-spacing: 1px;
            line-height: 1.25;
            text-transform: uppercase;
            background-color: #FDF2F2;
        }
        .sig-cell {
            width: 37%;
            text-align: right;
            vertical-align: bottom;
        }
        .sig-box {
            display: inline-block;
            width: 210px;
            text-align: center;
        }
        .sig-line {
            border-top: 1px solid #0F1115;
            padding-top: 4px;
            font-size: 10.5px;
            font-weight: bold;
            color: #0F1115;
        }
        .sig-role {
            font-size: 8px;
            color: #6B7280;
            margin-top: 2px;
        }
        .affiliations {
            margin-top: 6mm;
            padding-top: 2mm;
            border-top: 0.5px solid #E5DEC9;
            text-align: center;
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 7.5px;
            letter-spacing: 1px;
            text-transform: uppercase;
            color: #9CA3AF;
        }
    </style>
</head>
<body>
    <div class="frame-outer">
        <div class="frame-inner">
            @if($logoBase64)
                <img src="{{ $logoBase64 }}" alt="" class="watermark">
            @endif

            <table class="layout-table">
                <tr>
                    <td class="top-cell">
                        @if($logoBase64)
                            <div class="logo-box">
                                <img src="{{ $logoBase64 }}" alt="K'astelo">
                            </div>
                        @endif

                        <div class="school-name">K'astelo — Escola de Karaté • Leiria & Maceira</div>
                        <h1 class="diploma-title">Diploma de Graduação</h1>
                        <div class="diploma-subtitle">Certificado Oficial de Progressão Técnica</div>

                        <div class="ornament-line"></div>

                        <div class="certify-intro">A Direção Técnica da K'astelo — Karaté Leiria certifica que o(a) praticante</div>

                        <div>
                            <span class="student-name">{{ $aluno->nome }}</span>
                        </div>

                        <p class="certify-body">
                            cumpriu com mérito e disciplina os requisitos técnicos de <strong>Kihon</strong>, <strong>Kata</strong> e <strong>Kumite</strong>
                            em exame oficial realizado no <strong>Polo de {{ $aluno->polo }}</strong>, sendo-lhe conferida a graduação de:
                        </p>

                        <div class="grade-wrapper">
                            <div class="grade-card">{{ $exame->graduacao->nome }}</div>
                            @if($exame->resultado === 'Aprovado com Mérito')
                                <span class="merit-ribbon">★ Distinção Especial: Aprovado com Mérito ★</span>
                            @endif
                        </div>
                    </td>
                </tr>

                <tr>
                    <td class="bottom-cell">
                        <table class="footer-table">
                            <tr>
                                <td class="meta-cell">
                                    <strong>Data do Exame:</strong> {{ \Carbon\Carbon::parse($exame->data_exame)->format('d/m/Y') }}<br>
                                    @if($aluno->licenca_fnkp)
                                        <strong>Licença FNK-P:</strong> {{ $aluno->licenca_fnkp }}<br>
                                    @endif
                                    @if($exame->examinador)
                                        <strong>Júri / Examinador:</strong> {{ $exame->examinador }}<br>
                                    @endif
                                    <strong>Registo N.º:</strong> KST-{{ date('Y', strtotime($exame->data_exame)) }}-{{ str_pad($exame->id, 4, '0', STR_PAD_LEFT) }}
                                </td>

                                <td class="seal-cell">
                                    <div class="hanko-seal">
                                        K'ASTELO DOJO<br>
                                        KARATÉ LEIRIA<br>
                                        • SELO OFICIAL •
                                    </div>
                                </td>

                                <td class="sig-cell">
                                    <div class="sig-box">
                                        <div class="sig-line">Tiago Caetano</div>
                                        <div class="sig-role">Diretor Técnico • Treinador Grau I IPDJ</div>
                                    </div>
                                </td>
                            </tr>
                        </table>

                        <div class="affiliations">
                            Escola Filiada na Federação Nacional de Karaté - Portugal (FNK-P) & Associação Nacional de Artes Marciais (ANAM) • karateleiria.pt
                        </div>
                    </td>
                </tr>
            </table>
        </div>
    </div>
</body>
</html>
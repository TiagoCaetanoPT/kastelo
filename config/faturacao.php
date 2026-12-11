<?php

return [
    'driver' => env('INVOICING_DRIVER', 'simulador'), // simulador | moloni

    'emissor' => [
        'nome' => env('DOJO_NOME', "K'astelo — Karaté Leiria"),
        'nif' => env('DOJO_NIF', ''),
        'morada' => env('DOJO_MORADA', 'Leiria, Portugal'),
        'mencao_iva' => env('DOJO_MENCAO_IVA', 'Isento nos termos do Artigo 9.º do CIVA'),
    ],

    'moloni' => [
        'client_id' => env('MOLONI_CLIENT_ID'),
        'client_secret' => env('MOLONI_CLIENT_SECRET'),
        'company_id' => env('MOLONI_COMPANY_ID'),
        'document_set_id' => env('MOLONI_DOCUMENT_SET_ID'),
        'product_mensalidade_id' => env('MOLONI_PRODUCT_MENSALIDADE_ID'),
    ],
];
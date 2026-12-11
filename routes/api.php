<?php

use App\Http\Controllers\PagamentoOnlineController;
use Illuminate\Support\Facades\Route;

// Webhook externo para gateways de pagamento (IFTHENPAY / EUPAGO / futuras integrações)
Route::post('/webhooks/pagamentos/{gateway}', [PagamentoOnlineController::class, 'webhook'])
    ->middleware('throttle:60,1')
    ->name('api.pagamentos-online.webhook');
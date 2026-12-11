<?php

use App\Http\Controllers\AlunoController;
use App\Http\Controllers\DojoController;
use App\Http\Controllers\EventoController;
use App\Http\Controllers\FinanceiroController;
use App\Http\Controllers\GraduacaoController;
use App\Http\Controllers\PagamentoOnlineController;
use App\Http\Controllers\ParceriaController;
use App\Http\Controllers\PerfilController;
use App\Http\Controllers\PoloController;
use App\Http\Controllers\PublicoController;
use App\Http\Controllers\TreinoController;
use App\Http\Controllers\WhatsappController;
use Illuminate\Support\Facades\Route;

// =========================================================================
// 0. ROTAS PÚBLICAS (Portal Institucional & Aula Experimental)
// =========================================================================
Route::get('/', [PublicoController::class, 'home'])->name('home');
Route::get('/links-uteis', [PublicoController::class, 'linksUteis'])->name('links-uteis');
Route::get('/scoreboard', [PublicoController::class, 'scoreboard'])->name('scoreboard');
Route::get('/cronometro', [PublicoController::class, 'cronometro'])->name('cronometro');
Route::get('/sorteador', [PublicoController::class, 'sorteador'])->name('sorteador');
Route::get('/escaloes', [PublicoController::class, 'escaloes'])->name('escaloes');
Route::post('/aula-experimental', [PublicoController::class, 'storeAulaExperimental'])
    ->middleware('throttle:10,1') // Permite no máximo 10 pedidos por 1 minuto
    ->name('aula-experimental.store');


Route::middleware(['auth', 'verified'])->group(function () {

    // =====================================================================
    // 1. TODOS OS UTILIZADORES AUTENTICADOS (Diretor, Treinador, Admin, Aluno)
    // =====================================================================
    // Pagamentos Online (Geração & Simulação)
    Route::post('/pagamentos-online', [PagamentoOnlineController::class, 'store'])->name('pagamentos-online.store');
    Route::post('/pagamentos-online/{pagamentoOnline}/simular-pago', [PagamentoOnlineController::class, 'simularConfirmacao'])->name('pagamentos-online.simular');

    Route::get('/dashboard', [DojoController::class, 'index'])->name('dashboard');
    Route::match(['post', 'patch'], '/meu-perfil', [PerfilController::class, 'updateMeuPerfil'])->name('meu-perfil.update');
    Route::put('/minha-password', [PerfilController::class, 'updateMinhaPassword'])->name('minha-password.update');
    Route::get('/pagamentos/{pagamento}/recibo', [FinanceiroController::class, 'downloadReciboPdf'])->name('pagamentos.recibo.download');
    Route::get('/alunos/{aluno}/exames/{exame}/diploma', [AlunoController::class, 'diplomaExame'])->name('alunos.exames.diploma');
    Route::post('/portal/indicar-amigo', [DojoController::class, 'indicarAmigo'])->name('portal.indicar-amigo');

    // Eventos & Convocatórias (Staff)
    Route::post('/eventos', [EventoController::class, 'store'])->name('eventos.store');
    Route::put('/eventos/{evento}', [EventoController::class, 'update'])->name('eventos.update');
    Route::delete('/eventos/{evento}', [EventoController::class, 'destroy'])->name('eventos.destroy');
    Route::post('/eventos/{evento}/convocar', [EventoController::class, 'convocarAlunos'])->name('eventos.convocar');
    Route::get('/eventos/{evento}/exportar-fnkp', [EventoController::class, 'exportarFnkp'])->name('eventos.exportar-fnkp');

    Route::patch('/convocatorias/{convocatoria}', [EventoController::class, 'atualizarConvocatoria'])->name('convocatorias.update');
    Route::delete('/convocatorias/{convocatoria}', [EventoController::class, 'removerConvocatoria'])->name('convocatorias.destroy');
    // Resposta do Atleta no Portal
    Route::patch('/convocatorias/{convocatoria}/responder', [EventoController::class, 'responderAtleta'])->name('convocatorias.responder');

    // =====================================================================
    // 2. EQUIPA TÉCNICA + DIRETOR + ADMIN (Edição da ficha do atleta)
    // =====================================================================
    Route::middleware('role:diretor,administrativo,treinador')->group(function () {
        Route::put('/alunos/{aluno}', [AlunoController::class, 'update'])->name('alunos.update');
        Route::post('/alunos/{aluno}/exames', [AlunoController::class, 'storeExame'])->name('alunos.exames.store');
        Route::delete('/alunos/{aluno}/exames/{exame}', [AlunoController::class, 'destroyExame'])->name('alunos.exames.destroy');
    });

    // =====================================================================
    // 3. ÁREA TÉCNICA (Diretor & Treinador)
    // =====================================================================
    Route::middleware('role:diretor,treinador')->group(function () {
        Route::post('/presencas', [TreinoController::class, 'savePresencas'])->name('presencas.save');
        Route::patch('/sessoes-treino/{sessao}', [TreinoController::class, 'updateSessao'])->name('sessoes.update');
        Route::post('/planos', [TreinoController::class, 'storePlano'])->name('planos.store');
        Route::post('/planos/{plano}/duplicar', [TreinoController::class, 'duplicarPlano'])->name('planos.duplicar');
        Route::delete('/planos/{plano}', [TreinoController::class, 'destroyPlano'])->name('planos.destroy');
    });

    // =====================================================================
    // 4. CRM, SECRETARIA & FINANCEIRO (Diretor & Administrativo)
    // =====================================================================
    Route::middleware('role:diretor,administrativo')->group(function () {
        // Exportação & Gestão de Praticantes / Leads
        Route::get('/alunos/export', [DojoController::class, 'exportCsv'])->name('alunos.export');
        Route::post('/alunos', [AlunoController::class, 'store'])->name('alunos.store');
        Route::patch('/alunos/{aluno}/desativar', [AlunoController::class, 'destroy'])->name('alunos.destroy');
        Route::patch('/alunos/{aluno}/reativar', [AlunoController::class, 'reativar'])->name('alunos.reativar');
        Route::post('/pedidos/{pedido}/converter', [AlunoController::class, 'converterPedido'])->name('pedidos.converter');
        Route::patch('/pedidos/{pedido}/arquivar', [AlunoController::class, 'arquivarPedido'])->name('pedidos.arquivar');
        Route::post('/pedidos/{pedido}/whatsapp', [AlunoController::class, 'enviarWhatsappPedido'])->name('pedidos.whatsapp');
        Route::post('/graduacoes', [GraduacaoController::class, 'store'])->name('graduacoes.store');
        Route::put('/graduacoes/{graduacao}', [GraduacaoController::class, 'update'])->name('graduacoes.update');

        // Cobranças, Isenções & Upload de Recibos
        Route::patch('/alunos/{aluno}/mensalidade', [FinanceiroController::class, 'toggleMensalidade'])->name('alunos.mensalidade');
        Route::patch('/alunos/{aluno}/isentar-mes', [FinanceiroController::class, 'isentarMes'])->name('alunos.isentar-mes');
        Route::post('/pagamentos/{pagamento}/recibo', [FinanceiroController::class, 'uploadReciboPdf'])->name('pagamentos.recibo.upload');

        // Locais de Treino (Criar & Editar)
        Route::post('/polos', [PoloController::class, 'store'])->name('polos.store');
        Route::put('/polos/{polo}', [PoloController::class, 'update'])->name('polos.update');

        // Grupos WhatsApp
        Route::post('/whatsapp/sincronizar', [WhatsappController::class, 'sincronizar'])->name('whatsapp.sincronizar');
        Route::patch('/whatsapp/grupos/{grupo}/toggle', [WhatsappController::class, 'toggle'])->name('whatsapp.grupos.toggle');
        Route::get('/whatsapp/grupos/{grupo}/participantes', [WhatsappController::class, 'listarParticipantes'])->name('whatsapp.grupos.participantes');
        Route::post('/whatsapp/grupos/{grupo}/participante', [WhatsappController::class, 'gerirParticipante'])->name('whatsapp.grupos.gerir-participante');
        Route::post('/whatsapp/grupos/{grupo}/mensagem', [WhatsappController::class, 'enviarMensagem'])->name('whatsapp.grupos.mensagem');

        // Instituições Parceiras / Parcerias
        Route::post('/parcerias', [ParceriaController::class, 'store'])->name('parcerias.store');
        Route::match(['put', 'patch'], '/parcerias/{parceria}', [ParceriaController::class, 'update'])->name('parcerias.update');
        Route::delete('/parcerias/{parceria}', [ParceriaController::class, 'destroy'])->name('parcerias.destroy');
    });

    // =====================================================================
    // 5. EXCLUSIVO DIRETOR (Ações destrutivas estruturais)
    // =====================================================================
    Route::middleware('role:diretor')->group(function () {
        Route::delete('/polos/{polo}', [PoloController::class, 'destroy'])->name('polos.destroy');
        Route::delete('/graduacoes/{graduacao}', [GraduacaoController::class, 'destroy'])->name('graduacoes.destroy');
    });
});

require __DIR__ . '/auth.php';
<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Schema;

class Aluno extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id',
        'nome',
        'genero',
        'data_nascimento',
        'num_identificacao',
        'nif',
        'email',
        'telefone',
        'encarregado',
        'encarregado_parentesco',
        'encarregado_email',
        'encarregado_telefone',
        'morada',
        'codigo_postal',
        'localidade',
        'faturacao_diferente',
        'faturacao_nome',
        'faturacao_nif',
        'faturacao_morada',
        'faturacao_codigo_postal',
        'faturacao_localidade',
        'escalao',
        'polo_id',
        'parceria_id',
        'graduacao_id',
        'mensalidade_valor',
        'data_inicio_cobranca',
        'isento_mensalidade',
        'seguro_estado',
        'apto_exame',
        'notas',
        'notas_tecnicas',
        'notas_administrativas',
        'foto_path',
        'ativo',
        'proximo_exame_previsto',
        'indicado_por_aluno_id',
        'desconto_percentagem',
        'desconto_parceria_percentagem',
    ];

    protected $casts = [
        'apto_exame' => 'boolean',
        'ativo' => 'boolean',
        'faturacao_diferente' => 'boolean',
        'isento_mensalidade' => 'boolean',
        'mensalidade_valor' => 'decimal:2',
        'desconto_percentagem' => 'decimal:2',
        'desconto_parceria_percentagem' => 'decimal:2',
        'data_inicio_cobranca' => 'date',
        'proximo_exame_previsto' => 'date:Y-m-d',
    ];

    protected $appends = [
        'mensalidade_estado',
        'meses_em_atraso',
        'divida_acumulada',
        'proximo_mes_pendente',
        'meses_pendentes',
        'polo',
        'graduacao',
        'foto_url',
        'idade',
        'escalao_fnkp',
        'treinos_desde_ultimo_exame',
        'desconto_amigos',
        'desconto_parceria',
        'desconto_calculado',
        'mensalidade_final',
    ];

    protected static function booted(): void
    {
        static::saved(function (Aluno $aluno) {
            if ($aluno->indicado_por_aluno_id && ($aluno->wasRecentlyCreated || $aluno->wasChanged(['ativo', 'indicado_por_aluno_id']))) {
                static::recalcularDescontoPadrinho($aluno->indicado_por_aluno_id);
            }

            if ($aluno->wasChanged('indicado_por_aluno_id') && $aluno->getOriginal('indicado_por_aluno_id')) {
                static::recalcularDescontoPadrinho($aluno->getOriginal('indicado_por_aluno_id'));
            }
        });

        static::deleted(function (Aluno $aluno) {
            if ($aluno->indicado_por_aluno_id) {
                static::recalcularDescontoPadrinho($aluno->indicado_por_aluno_id);
            }
        });

        if (method_exists(static::class, 'restored')) {
            static::restored(function (Aluno $aluno) {
                if ($aluno->indicado_por_aluno_id) {
                    static::recalcularDescontoPadrinho($aluno->indicado_por_aluno_id);
                }
            });
        }
    }

    public static function recalcularDescontoPadrinho(int $padrinhoId): void
    {
        if (
            !Schema::hasColumn('alunos', 'indicado_por_aluno_id') ||
            !Schema::hasColumn('alunos', 'desconto_percentagem')
        ) {
            return;
        }

        $padrinho = static::find($padrinhoId);
        if (!$padrinho) {
            return;
        }

        $ativos = $padrinho->afilhados()->where('ativo', true)->count();
        $novoDesconto = min(30, $ativos * 10);

        $padrinho->updateQuietly([
            'desconto_percentagem' => $novoDesconto,
        ]);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function presencas(): HasMany
    {
        return $this->hasMany(Presenca::class)->orderByDesc('data_treino');
    }

    public function pagamentos(): HasMany
    {
        return $this->hasMany(PagamentoMensal::class)->orderByDesc('ano')->orderByDesc('mes');
    }

    /**
     * Devolve a lista de meses (YYYY-MM) em falta desde data_inicio_cobranca até hoje.
     */
    public function obterMesesPendentes(): array
    {
        if (!$this->ativo || $this->isento_mensalidade) {
            return [];
        }

        $inicio = ($this->data_inicio_cobranca ?? $this->created_at ?? now())->copy()->startOfMonth();
        $fim = now()->startOfMonth();

        if ($inicio->gt($fim)) {
            return [];
        }

        $regularizados = $this->relationLoaded('pagamentos')
            ? $this->pagamentos->whereIn('estado', ['Pago', 'Isento'])
            : $this->pagamentos()->whereIn('estado', ['Pago', 'Isento'])->get();

        $chavesRegularizadas = [];
        foreach ($regularizados as $p) {
            $chavesRegularizadas[sprintf('%04d-%02d', $p->ano, $p->mes)] = true;
        }

        $pendentes = [];
        $cursor = $inicio->copy();
        while ($cursor->lte($fim)) {
            $chave = $cursor->format('Y-m');
            if (!isset($chavesRegularizadas[$chave])) {
                $pendentes[] = [
                    'ano' => (int) $cursor->year,
                    'mes' => (int) $cursor->month,
                    'label' => $cursor->format('m/Y'),
                ];
            }
            $cursor->addMonth();
        }

        return $pendentes;
    }

    protected function mesesEmAtraso(): Attribute
    {
        return Attribute::get(fn() => count($this->obterMesesPendentes()));
    }

    protected function dividaAcumulada(): Attribute
    {
        return Attribute::get(function () {
            $qtd = count($this->obterMesesPendentes());
            if ($qtd === 0) {
                return 0.0;
            }

            return round($qtd * (float) $this->mensalidade_final, 2);
        });
    }

    protected function proximoMesPendente(): Attribute
    {
        return Attribute::get(function () {
            $pendentes = $this->obterMesesPendentes();

            return $pendentes[0] ?? null;
        });
    }

    protected function mensalidadeEstado(): Attribute
    {
        return Attribute::get(function () {
            if ($this->isento_mensalidade) {
                return 'Isento';
            }

            return count($this->obterMesesPendentes()) > 0 ? 'Pendente' : 'Pago';
        });
    }

    protected function mesesPendentes(): Attribute
    {
        return Attribute::get(fn() => $this->obterMesesPendentes());
    }

    public function poloRelacao()
    {
        return $this->belongsTo(Polo::class, 'polo_id');
    }

    public function getPoloAttribute(): string
    {
        return $this->poloRelacao?->nome ?? 'Sem Polo';
    }

    public function graduacaoRelacao()
    {
        return $this->belongsTo(Graduacao::class, 'graduacao_id');
    }

    public function getGraduacaoAttribute(): string
    {
        return $this->graduacaoRelacao?->nome ?? 'Branco (10.º Kyu)';
    }

    protected function fotoUrl(): Attribute
    {
        return Attribute::get(function () {
            if (!$this->foto_path) {
                return null;
            }

            $caminhoLimpo = ltrim($this->foto_path, '/');

            return asset('storage/' . $caminhoLimpo);
        });
    }

    public function examesGraduacao()
    {
        return $this->hasMany(ExameGraduacao::class, 'aluno_id')->orderByDesc('data_exame');
    }

    public function getIdadeAttribute(): ?int
    {
        return $this->data_nascimento ? Carbon::parse($this->data_nascimento)->age : null;
    }

    /**
     * Escalão competitivo oficial FNK-P (Época 2026/2027 - Campeonato Nacional)
     */
    public function getEscalaoFnkpAttribute(): string
    {
        if (!$this->data_nascimento) {
            return 'Sem data nasc.';
        }

        $dt = Carbon::parse($this->data_nascimento)->format('Y-m-d');

        if ($dt > '2017-05-16') {
            return 'Infantil';
        }
        if ($dt >= '2015-05-16' && $dt <= '2017-05-15') {
            return 'Iniciado';
        }
        if ($dt >= '2013-02-06' && $dt <= '2015-05-15') {
            return 'Juvenil';
        }
        if ($dt >= '2011-02-06' && $dt <= '2013-02-05') {
            return 'Cadete';
        }
        if ($dt >= '2009-02-06' && $dt <= '2011-02-05') {
            return 'Júnior';
        }
        if ($dt >= '2006-02-06' && $dt <= '2009-02-05') {
            return 'Sub-21';
        }

        return 'Sénior';
    }

    public function getTreinosDesdeUltimoExameAttribute(): int
    {
        $ultimoExameAprovado = $this->examesGraduacao()
            ->whereIn('resultado', ['Aprovado', 'Aprovado com Mérito'])
            ->orderByDesc('data_exame')
            ->first();

        $query = $this->presencas()->where('estado', 'Presente');

        if ($ultimoExameAprovado) {
            $query->whereDate('data_treino', '>', $ultimoExameAprovado->data_exame);
        }

        return $query->count();
    }

    public function convocatorias()
    {
        return $this->hasMany(Convocatoria::class);
    }

    public function padrinho()
    {
        return $this->belongsTo(Aluno::class, 'indicado_por_aluno_id')->withTrashed();
    }

    public function afilhados()
    {
        return $this->hasMany(Aluno::class, 'indicado_por_aluno_id');
    }

    public function afilhadosAtivos()
    {
        return $this->hasMany(Aluno::class, 'indicado_por_aluno_id')->where('ativo', true);
    }

    public function parceria(): BelongsTo
    {
        return $this->belongsTo(Parceria::class, 'parceria_id');
    }

    public function parcerias(): BelongsToMany
    {
        return $this->belongsToMany(Parceria::class, 'aluno_parceria')
            ->withPivot('desconto_percentagem')
            ->withTimestamps();
    }

    public function getDescontoAmigosAttribute(): float
    {
        if (!Schema::hasColumn('alunos', 'indicado_por_aluno_id')) {
            return 0.0;
        }

        $ativos = $this->relationLoaded('afilhados')
            ? $this->afilhados->where('ativo', true)->count()
            : $this->afilhadosAtivos()->count();

        return (float) min(30, $ativos * 10);
    }

    public function getDescontoParceriaAttribute(): float
    {
        $somaPivot = 0.0;

        if (Schema::hasTable('aluno_parceria')) {
            $colecaoParcerias = $this->relationLoaded('parcerias')
                ? $this->parcerias
                : $this->parcerias()->get();

            foreach ($colecaoParcerias as $parceriaItem) {
                if (isset($parceriaItem->ativo) && !$parceriaItem->ativo) {
                    continue;
                }
                $percent = $parceriaItem->pivot?->desconto_percentagem ?? $parceriaItem->desconto_percentagem ?? 0;
                $somaPivot += (float) $percent;
            }
        }

        if ($somaPivot > 0) {
            return (float) min(50, round($somaPivot, 2));
        }

        $viaRelacaoSingular = Schema::hasTable('parcerias') && ($this->parceria?->ativo ?? true)
            ? (float) ($this->parceria?->desconto_percentagem ?? 0)
            : 0.0;

        $viaColuna = Schema::hasColumn('alunos', 'desconto_parceria_percentagem')
            ? (float) ($this->desconto_parceria_percentagem ?? 0)
            : 0.0;

        return (float) min(50, max($viaRelacaoSingular, $viaColuna));
    }

    public function getDescontoCalculadoAttribute(): float
    {
        $total = $this->desconto_amigos + $this->desconto_parceria;

        return (float) min(100, max(0, $total));
    }

    public function getMensalidadeFinalAttribute(): float
    {
        $base = (float) $this->mensalidade_valor;
        $desconto = $this->desconto_calculado;

        return round(max(0, $base * (1 - ($desconto / 100))), 2);
    }
}
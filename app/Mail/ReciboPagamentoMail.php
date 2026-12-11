<?php

namespace App\Mail;

use App\Models\PagamentoMensal;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;

class ReciboPagamentoMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly PagamentoMensal $pagamento,
        public readonly ?string $caminhoPdf = null
    ) {
        $this->pagamento->loadMissing(['aluno.poloRelacao']);
    }

    public function envelope(): Envelope
    {
        $periodo = sprintf('%02d/%04d', $this->pagamento->mes, $this->pagamento->ano);
        $numero = $this->pagamento->numero_recibo ?: "Mensalidade {$periodo}";

        return new Envelope(
            subject: "Recibo de Pagamento ({$numero}) — {$periodo}",
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.recibo-pagamento',
            with: [
                'pagamento' => $this->pagamento,
                'aluno' => $this->pagamento->aluno,
                'periodo' => sprintf('%02d/%04d', $this->pagamento->mes, $this->pagamento->ano),
            ],
        );
    }

    public function attachments(): array
    {
        $caminho = $this->caminhoPdf ?: $this->pagamento->recibo_pdf_path;

        if (! $caminho || ! Storage::disk('local')->exists($caminho)) {
            return [];
        }

        $nomeFicheiro = sprintf(
            'Recibo_%02d_%04d_%s.pdf',
            $this->pagamento->mes,
            $this->pagamento->ano,
            \Illuminate\Support\Str::slug($this->pagamento->aluno->nome ?? 'atleta')
        );

        return [
            Attachment::fromStorageDisk('local', $caminho)
                ->as($nomeFicheiro)
                ->withMime('application/pdf'),
        ];
    }
}
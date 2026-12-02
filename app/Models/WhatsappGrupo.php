<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WhatsappGrupo extends Model
{
    protected $table = 'whatsapp_grupos';

    protected $fillable = [
        'jid',
        'nome',
        'polo_id',
        'ativo',
    ];

    protected $casts = [
        'ativo' => 'boolean',
    ];

    public function polo()
    {
        return $this->belongsTo(Polo::class);
    }
}
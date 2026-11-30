<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class WorkPhaseImage extends Model
{
    protected $fillable = [
        'fllav',
        'opart',
        'file_name',
        'file_path',
        'mime_type',
        'file_size',
        'uploaded_by',
    ];

    protected $casts = [
        'file_size' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    protected $appends = ['url'];

    /**
     * Relazione con l'utente che ha caricato l'immagine
     */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /**
     * Ottiene l'URL pubblico dell'immagine
     */
    public function getUrlAttribute(): string
    {
        // URL relativo servito da Laravel: non dipende da APP_URL ne dal symlink
        // public/storage, che in Docker spesso mancano o puntano all'host sbagliato.
        return route('work-phase-images.file', $this, absolute: false);
    }

    /**
     * Elimina il file fisico quando viene eliminato il record
     */
    protected static function booted(): void
    {
        static::deleting(function (WorkPhaseImage $image) {
            if (Storage::disk('public')->exists($image->file_path)) {
                Storage::disk('public')->delete($image->file_path);
            }
        });
    }
}

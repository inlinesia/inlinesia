<?php

namespace App\Models;

use Database\Factories\EventFileFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventFile extends Model
{
    /** @use HasFactory<EventFileFactory> */
    use HasFactory;

    protected $fillable = [
        'event_id',
        'uploaded_by',
        'title',
        'original_name',
        'path',
    ];

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}

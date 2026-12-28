<?php

namespace App\Models;

use App\Support\UtcDateTime;
use Illuminate\Database\Eloquent\Model;

/** Imagen validada: original y derivado privados, entregados solo tras autorizar su revisión. */
class MediaAsset extends Model
{
    public $timestamps = false;

    protected $fillable = ['public_id', 'owner_id', 'original_path', 'derived_path', 'mime', 'bytes', 'width', 'height', 'created_at'];

    /** Convierte exclusivamente los campos tipados del registro persistido. */
    protected function casts(): array
    {
        return ['created_at' => UtcDateTime::class];
    }
}

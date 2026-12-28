<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Orden de fotografías de una revisión; la posición cero es la principal. */
class ListingImage extends Model
{
    public $timestamps = false;

    protected $fillable = ['revision_id', 'media_asset_id', 'position'];

    /** Derivado seguro y propiedad del recurso asociado a esta posición. */
    public function asset(): BelongsTo
    {
        return $this->belongsTo(MediaAsset::class, 'media_asset_id');
    }
}

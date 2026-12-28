<?php

namespace App\Models;

use App\Enums\SellerType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Perfil público mínimo; su propietario y tipo se autorizan en servidor. */
class SellerProfile extends Model
{
    use HasFactory;

    protected $fillable = ['public_name', 'seller_type', 'bio'];

    /** Interpreta el tipo declarado como enum y evita valores de dominio desconocidos. */
    protected function casts(): array
    {
        return ['seller_type' => SellerType::class];
    }

    /**
     * Cuenta propietaria; no exponer sus campos privados al presentar este perfil.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

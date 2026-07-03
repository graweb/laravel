<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $company_id
 * @property int $catalog_id
 * @property-read Company|null $company
 * @property-read Catalog|null $catalog
 */
class CompanyCatalog extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'company_catalogs';

    protected $fillable = [
        'company_id',
        'catalog_id',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    public function catalog(): BelongsTo
    {
        return $this->belongsTo(Catalog::class, 'catalog_id');
    }
}

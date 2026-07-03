<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property string|null $hscode
 * @property string|null $product
 * @property-read Collection<int, ProductCompany> $productCompanies
 *
 * @method static Builder<static> query()
 * @method static Collection<int, static> all($columns = ['*'])
 */
class Products extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'products';

    protected $fillable = [
        'hscode',
        'product',
    ];

    /**
     * @return HasMany<ProductCompany, $this>
     */
    public function productCompanies(): HasMany
    {
        return $this->hasMany(ProductCompany::class, 'product_id');
    }
}

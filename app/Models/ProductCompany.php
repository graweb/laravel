<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int|null $user_id
 * @property int $company_id
 * @property int $product_id
 * @property string|null $business_name
 * @property string|null $product_type
 * @property bool $is_active
 * @property string|null $description
 * @property string|null $product_name
 * @property string|null $product_hscode
 * @property string|null $fantasy_name
 * @property string|null $company_name
 * @property string|null $alias
 * @property string|null $website
 * @property bool|null $is_managed_by_woman
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read Company|null $company
 * @property-read Products|null $product
 * @property-read User|null $user
 *
 * @method static Builder<static> query()
 * @method static Collection<int, static> all($columns = ['*'])
 */
class ProductCompany extends Model
{
    use HasFactory;

    protected $table = 'product_companies';

    protected $fillable = [
        'user_id',
        'company_id',
        'product_id',
        'business_name',
        'product_type',
        'is_active',
        'description',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    /**
     * @return BelongsTo<Products, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Products::class, 'product_id');
    }
}

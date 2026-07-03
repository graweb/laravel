<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property int|null $user_id
 * @property string|null $fantasy_name
 * @property string|null $company_name
 * @property bool|null $is_managed_by_woman
 * @property string|null $alias
 * @property string|null $description
 * @property string|null $website
 * @property string|null $linkedin
 * @property-read User|null $user
 * @property-read Collection<int, ProductCompany> $productCompanies
 *
 * @method static Builder<static> query()
 * @method static Collection<int, static> all($columns = ['*'])
 */
class Company extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'companies';

    protected $fillable = [
        'user_id',
        'cnpj',
        'fantasy_name',
        'company_name',
        'is_managed_by_woman',
        'alias',
        'international_name',
        'description',
        'website',
        'marketplace',
        'facebook',
        'instagram',
        'linkedin',
        'youtube',
        'wechat',
        'publish_state',
        'is_visible',
    ];

    protected $casts = [
        'is_managed_by_woman' => 'boolean',
        'is_visible' => 'boolean',
    ];

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<ProductCompany, $this>
     */
    public function productCompanies(): HasMany
    {
        return $this->hasMany(ProductCompany::class, 'company_id');
    }

    /**
     * @return HasMany<CompanyFile, $this>
     */
    public function companyFiles(): HasMany
    {
        return $this->hasMany(CompanyFile::class, 'company_id');
    }

    /**
     * @return HasOne<CompanyFile, $this>
     */
    public function companyLogo(): HasOne
    {
        return $this->hasOne(CompanyFile::class, 'company_id')
            ->where('file_type', 'logo')
            ->latestOfMany();
    }
}

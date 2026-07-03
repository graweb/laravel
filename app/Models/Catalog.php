<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property int|null $user_id
 * @property string|null $title
 * @property string|null $start_date
 * @property string|null $end_date
 * @property string|null $url
 * @property string|null $description
 * @property string|null $situation
 * @property-read User|null $user
 * @property-read Collection<int, ProductCompany> $productCompanies
 *
 * @method static Builder<static> query()
 * @method static Collection<int, static> all($columns = ['*'])
 */
class Catalog extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'catalogs';

    protected $fillable = [
        'user_id',
        'title',
        'start_date',
        'end_date',
        'url',
        'description',
        'situation',
    ];

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

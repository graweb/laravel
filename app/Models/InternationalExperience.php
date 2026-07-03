<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $company_id
 * @property string $name
 * @property int $year
 * @property string $experience_type
 * @property-read Company $company
 */
class InternationalExperience extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'international_experiences';

    protected $fillable = [
        'company_id',
        'name',
        'year',
        'experience_type',
    ];

    /**
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'company_id');
    }
}

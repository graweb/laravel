<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property int $company_id
 * @property string $name
 * @property string $last_name
 * @property string $cpf
 * @property string $email
 * @property string $position
 * @property string $user_profile
 * @property mixed $languages
 * @property-read Company $company
 * @property-read \Illuminate\Database\Eloquent\Collection<int, MemberPhone> $phones
 */
class CompanyMemberGcp extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'company_members';

    protected $fillable = [
        'company_id',
        'name',
        'last_name',
        'cpf',
        'email',
        'position',
        'user_profile',
        'languages',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    public function phones()
    {
        return $this->hasMany(MemberPhone::class, 'member_id');
    }
}

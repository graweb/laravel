<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property int $company_id
 * @property string|null $title
 * @property string|null $url
 * @property string|null $file_type
 */
class CompanyFile extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'company_files';

    protected $fillable = [
        'company_id',
        'title',
        'url',
        'file_type',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class, 'company_id');
    }
}

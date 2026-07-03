<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MemberPhone extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'member_phones';

    protected $fillable = [
        'member_id',
        'country_code',
        'phone_number',
    ];
}

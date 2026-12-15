<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use App\Member;

class Person extends Model
{
    protected $table = 'persons';

    protected $casts = [
        'geburtsdatum' => 'date',
    ];

    public function member()
    {
        return $this->belongsTo(Member::class, 'memberID', 'id');
    }
}

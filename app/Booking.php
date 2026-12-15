<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class Booking extends Model
{
    public function kostenstelle()
    {
        return $this->hasOne(Account::class, 'id', 'kostenstelle');
    }
	
    public function sollkonto()
    {
        return $this->hasOne(Account::class, 'id', 'sollkonto');
    }
	
    public function sachkonto()
    {
        return $this->hasOne(Account::class, 'id', 'sachkonto');
    }
	
    public function habenkonto()
    {
        return $this->hasOne(Account::class, 'id', 'habenkonto');
    }
}

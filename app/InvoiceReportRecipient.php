<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class InvoiceReportRecipient extends Model
{
    protected $fillable = ['email', 'name'];
}

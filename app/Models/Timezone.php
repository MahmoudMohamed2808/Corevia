<?php

namespace App\Models;

use Database\Factories\TimezoneFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Timezone extends Model
{
    /** @use HasFactory<TimezoneFactory> */
    use HasFactory;

    /** @var array<int, string> */
    protected $guarded = [];

    public $timestamps = false;
}

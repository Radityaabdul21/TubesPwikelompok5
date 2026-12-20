<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BrainMaterial extends Model
{
    protected $fillable = [
        'name',
        'category',
        'card_set',
        'description',
    ];
}

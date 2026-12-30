<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CranialRoom extends Model
{
    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['id', 'code', 'state'];

    protected $hidden = ['state'];

    protected function casts(): array
    {
        return ['state' => 'array'];
    }

    public function members(): HasMany
    {
        return $this->hasMany(CranialRoomMember::class);
    }
}

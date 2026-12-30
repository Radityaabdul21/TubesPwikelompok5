<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CranialRoomMember extends Model
{
    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['id', 'cranial_room_id', 'name', 'slot', 'token_hash'];

    protected $hidden = ['token_hash'];

    public function room(): BelongsTo
    {
        return $this->belongsTo(CranialRoom::class, 'cranial_room_id');
    }
}

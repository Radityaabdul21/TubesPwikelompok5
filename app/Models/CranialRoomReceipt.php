<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CranialRoomReceipt extends Model
{
    protected $fillable = ['cranial_room_id', 'cranial_room_member_id', 'action_id', 'fingerprint', 'response'];

    protected $hidden = ['fingerprint', 'response'];

    protected function casts(): array
    {
        return ['response' => 'array'];
    }
}

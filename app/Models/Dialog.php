<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Dialog extends Model
{
    protected $fillable = [
        'qb_dialog_id',
        'type',
        'name',
        'occupants',
        'last_message',
        'last_message_date_sent',
    ];

    protected $casts = [
        'occupants' => 'array',
        'last_message_date_sent' => 'datetime',
    ];

    public function messages()
    {
        return $this->hasMany(Message::class, 'qb_dialog_id', 'qb_dialog_id');
    }

    public function getOccupantUsersAttribute()
    {
        if (!$this->occupants) return collect();
        
        return User::whereIn('qb_id', $this->occupants)->get();
    }

    public function isPrivate()
    {
        return $this->type === 3;
    }

    public function isGroup()
    {
        return $this->type === 2;
    }
}
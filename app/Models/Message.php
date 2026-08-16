<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Message extends Model
{
    protected $fillable = [
        'qb_message_id',
        'qb_dialog_id',
        'sender_id',
        'message',
        'date_sent',
        'attachments',
    ];

    protected $casts = [
        'date_sent' => 'datetime',
        'attachments' => 'array',
    ];

    public function dialog()
    {
        return $this->belongsTo(Dialog::class, 'qb_dialog_id', 'qb_dialog_id');
    }

    public function sender()
    {
        return $this->belongsTo(User::class, 'sender_id', 'qb_id');
    }
}
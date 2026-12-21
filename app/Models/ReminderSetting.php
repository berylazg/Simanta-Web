<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReminderSetting extends Model
{
    protected $fillable = [
        'status',
        'admin_email',
        'reminder_time',
        'h30',
        'h14',
        'h7',
        'h3',
        'h1',
    ];

    protected $casts = [
        'status' => 'boolean',
        'h30'    => 'boolean',
        'h14'    => 'boolean',
        'h7'     => 'boolean',
        'h3'     => 'boolean',
        'h1'     => 'boolean',
    ];
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Settings extends Model
{
    use HasFactory;

    protected $fillable = [
        'site_name',
        'site_logo',
        'whatsapp_phone',
        'opening_hours',
        'automatic_messages',
        'show_opening_hours_warning',
        'whatsapp_bot_enabled',
        'loyalty_program_enabled',
        'cover_image',
        'profile_image',
        'opening_time',
        'closing_time',
        'twilio_sid',
        'twilio_auth_token',
        'twilio_whatsapp_number',
    ];

    protected $casts = [
        'show_opening_hours_warning' => 'boolean',
        'whatsapp_bot_enabled' => 'boolean',
        'loyalty_program_enabled' => 'boolean',
        'opening_time' => 'datetime',
        'closing_time' => 'datetime',
    ];
}

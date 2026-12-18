<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Outbox extends Model
{
    protected $table = 'outbox';

    protected $fillable = ['event_id', 'type', 'payload', 'attempts', 'available_at', 'processed_at', 'failed_at', 'last_error'];

    protected $casts = ['payload' => 'array', 'available_at' => 'datetime', 'processed_at' => 'datetime', 'failed_at' => 'datetime'];
}

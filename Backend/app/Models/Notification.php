<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Notification extends Model
{
    protected $primaryKey = 'notificationId';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'notificationId',
        'userId',
        'triggeredBy',
        'type',
        'message',
        'is_read',
    ];

    protected static function boot()
    {
        parent::boot();
        static::creating(function ($model) {
            if (empty($model->notificationId)) {
                $model->notificationId = (string) Str::uuid();
            }
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'userId', 'userId');
    }
}
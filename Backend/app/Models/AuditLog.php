<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    /*

     */
    public $timestamps = false;

    protected $fillable = [
        'application_id',
        'job_requisition_id',
        'user_id',
        'action_type',
        'old_state',
        'new_state',
        'changed_at'
    ];


    protected static function booted()
    {
        static::creating(function ($auditLog) {
            $auditLog->changed_at = $auditLog->changed_at ?? now();
        });
    }

    public function application()
    {
        return $this->belongsTo(Application::class);
    }

    protected $casts = [
        'changed_at' => 'datetime',
    ];
}

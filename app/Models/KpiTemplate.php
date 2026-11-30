<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class KpiTemplate extends Model
{
    use HasFactory;

    public const LEVEL_DEPARTMENT = 'department';
    public const LEVEL_MANAGER = 'manager';
    public const LEVEL_INDIVIDUAL = 'individual';

    protected $fillable = [
        'template_code',
        'version',
        'previous_template_id',
        'title',
        'template_level',
        'department_id',
        'is_active',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function items()
    {
        return $this->hasMany(KpiTemplateItem::class)->orderBy('sort_order');
    }

    public function previousTemplate()
    {
        return $this->belongsTo(KpiTemplate::class, 'previous_template_id');
    }

    public function nextVersions()
    {
        return $this->hasMany(KpiTemplate::class, 'previous_template_id');
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function evaluations()
    {
        return $this->hasMany(KpiEvaluation::class);
    }
}

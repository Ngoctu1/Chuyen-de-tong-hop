<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Department extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'manager_employee_id',
        'description',
        'status',
    ];

    public function manager()
    {
        return $this->belongsTo(Employee::class, 'manager_employee_id');
    }

    public function employees()
    {
        return $this->hasMany(Employee::class);
    }

    public function kpiTemplates()
    {
        return $this->hasMany(KpiTemplate::class);
    }

    public function kpiEvaluations()
    {
        return $this->hasMany(KpiEvaluation::class);
    }
}

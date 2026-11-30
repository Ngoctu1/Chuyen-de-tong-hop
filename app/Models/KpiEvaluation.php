<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class KpiEvaluation extends Model
{
    use HasFactory;

    public const TYPE_DEPARTMENT = 'department';
    public const TYPE_MANAGER = 'manager';
    public const TYPE_INDIVIDUAL = 'individual';

    public const STATUS_DRAFT = 'draft';
    public const STATUS_SELF_SUBMITTED = 'self_submitted';
    public const STATUS_EVALUATED = 'evaluated';

    protected $fillable = [
        'kpi_period_id',
        'kpi_template_id',
        'evaluation_type',
        'department_id',
        'employee_id',
        'self_score_details',
        'official_score_details',
        'raw_score',
        'department_score_snapshot',
        'final_combined_kpi',
        'evaluator_id',
        'evaluated_at',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'self_score_details' => 'array',
            'official_score_details' => 'array',
            'raw_score' => 'decimal:2',
            'department_score_snapshot' => 'decimal:2',
            'final_combined_kpi' => 'decimal:2',
            'evaluated_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (KpiEvaluation $evaluation) {
            if ($evaluation->employee_id === null) {
                $exists = static::query()
                    ->where('kpi_period_id', $evaluation->kpi_period_id)
                    ->where('evaluation_type', $evaluation->evaluation_type)
                    ->where('department_id', $evaluation->department_id)
                    ->whereNull('employee_id')
                    ->when($evaluation->exists, fn ($q) => $q->where('id', '!=', $evaluation->id))
                    ->exists();

                if ($exists) {
                    throw ValidationException::withMessages([
                        'department_id' => 'Đã tồn tại phiếu đánh giá KPI cấp phòng ban cho phòng ban này trong kỳ.',
                    ]);
                }
            }
        });
    }

    public function period()
    {
        return $this->belongsTo(KpiPeriod::class, 'kpi_period_id');
    }

    public function template()
    {
        return $this->belongsTo(KpiTemplate::class, 'kpi_template_id');
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function evaluator()
    {
        return $this->belongsTo(User::class, 'evaluator_id');
    }
}

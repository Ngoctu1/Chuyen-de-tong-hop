<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EmployeeDocument extends Model
{
    use HasFactory;

    public $timestamps = false;

    public const TYPE_CCCD = 'cccd';
    public const TYPE_CV = 'cv';
    public const TYPE_DEGREE = 'degree';
    public const TYPE_DEPENDENT_PROOF = 'dependent_proof';
    public const TYPE_OTHER = 'other';

    protected $fillable = [
        'employee_id',
        'doc_type',
        'title',
        'file_path',
        'uploaded_by',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}

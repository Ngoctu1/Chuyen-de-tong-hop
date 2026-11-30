<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class KpiTemplateItem extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'kpi_template_id',
        'criterion_name',
        'description',
        'weight',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'weight' => 'decimal:2',
            'sort_order' => 'integer',
        ];
    }

    public function template()
    {
        return $this->belongsTo(KpiTemplate::class, 'kpi_template_id');
    }
}

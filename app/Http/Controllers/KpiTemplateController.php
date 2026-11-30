<?php

namespace App\Http\Controllers;

use App\Models\{Department, KpiTemplate};
use App\Services\KpiEvaluationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class KpiTemplateController extends Controller
{
    public function __construct(
        private readonly KpiEvaluationService $kpiService
    ) {}

    public function index(Request $request)
    {
        Gate::authorize('viewAny', KpiTemplate::class);

        $level = $request->query('level');
        $onlyActive = $request->query('active', 'all');
        $departmentId = $request->query('department_id');

        $templates = KpiTemplate::with(['items', 'department', 'creator', 'previousTemplate'])
            ->withCount('evaluations')
            ->when($level && in_array($level, [
                KpiTemplate::LEVEL_DEPARTMENT,
                KpiTemplate::LEVEL_MANAGER,
                KpiTemplate::LEVEL_INDIVIDUAL,
            ], true), fn ($q) => $q->where('template_level', $level))
            ->when($onlyActive === '1', fn ($q) => $q->where('is_active', true))
            ->when($departmentId, fn ($q) => $q->where('department_id', $departmentId))
            ->orderByDesc('is_active')
            ->orderBy('template_code')
            ->orderByDesc('version')
            ->get();

        $departments = Department::where('status', 'active')
            ->where('code', '!=', 'PB-BGD')
            ->orderBy('name')
            ->get();

        $stats = [
            'total_versions' => KpiTemplate::count(),
            'active_templates' => KpiTemplate::where('is_active', true)->count(),
            'dept_templates' => KpiTemplate::where('template_level', KpiTemplate::LEVEL_DEPARTMENT)->where('is_active', true)->count(),
            'mgr_templates' => KpiTemplate::where('template_level', KpiTemplate::LEVEL_MANAGER)->where('is_active', true)->count(),
            'ind_templates' => KpiTemplate::where('template_level', KpiTemplate::LEVEL_INDIVIDUAL)->where('is_active', true)->count(),
        ];

        return view('admin.kpi.templates.index', compact(
            'templates',
            'departments',
            'stats',
            'level',
            'onlyActive',
            'departmentId'
        ));
    }

    public function create()
    {
        Gate::authorize('create', KpiTemplate::class);

        $departments = Department::where('status', 'active')
            ->where('code', '!=', 'PB-BGD')
            ->orderBy('name')
            ->get();

        return view('admin.kpi.templates.form', [
            'template' => null,
            'departments' => $departments,
        ]);
    }

    public function store(Request $request)
    {
        Gate::authorize('create', KpiTemplate::class);

        $validated = $request->validate([
            'template_code' => ['required', 'string', 'max:50'],
            'title' => ['required', 'string', 'max:200'],
            'template_level' => ['required', 'in:department,manager,individual'],
            'department_id' => ['nullable', 'exists:departments,id'],
            'is_active' => ['nullable', 'boolean'],
            'items' => ['required', 'array', 'min:1'],
        ]);

        $template = $this->kpiService->createTemplate(
            $request->user(),
            [
                ...$validated,
                'is_active' => $request->boolean('is_active', true),
            ],
            $request->input('items', [])
        );

        return redirect()
            ->route('kpi-templates.show', $template)
            ->with('success', "Đã tạo biểu mẫu KPI {$template->template_code} (v{$template->version}) với tổng trọng số 100%.");
    }

    public function show(KpiTemplate $kpiTemplate)
    {
        Gate::authorize('view', $kpiTemplate);

        $kpiTemplate->load(['items', 'department', 'creator', 'previousTemplate']);

        $versionHistory = KpiTemplate::with(['creator', 'items'])
            ->withCount('evaluations')
            ->where('template_code', $kpiTemplate->template_code)
            ->orderByDesc('version')
            ->get();

        return view('admin.kpi.templates.show', [
            'template' => $kpiTemplate,
            'versionHistory' => $versionHistory,
        ]);
    }

    public function edit(KpiTemplate $kpiTemplate)
    {
        Gate::authorize('update', $kpiTemplate);

        $kpiTemplate->load(['items', 'department']);

        $departments = Department::where('status', 'active')
            ->where('code', '!=', 'PB-BGD')
            ->orderBy('name')
            ->get();

        return view('admin.kpi.templates.form', [
            'template' => $kpiTemplate,
            'departments' => $departments,
        ]);
    }

    public function update(Request $request, KpiTemplate $kpiTemplate)
    {
        Gate::authorize('update', $kpiTemplate);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'department_id' => ['nullable', 'exists:departments,id'],
            'items' => ['required', 'array', 'min:1'],
        ]);

        $newVersion = $this->kpiService->createNextVersion(
            $request->user(),
            $kpiTemplate,
            $validated,
            $request->input('items', [])
        );

        return redirect()
            ->route('kpi-templates.show', $newVersion)
            ->with('success', "Đã phát hành phiên bản mới v{$newVersion->version} cho biểu mẫu {$newVersion->template_code} (bảo toàn lịch sử phiên bản v{$kpiTemplate->version}).");
    }
}

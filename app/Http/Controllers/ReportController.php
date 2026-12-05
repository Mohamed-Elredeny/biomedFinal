<?php
namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Equipment;
use App\Models\Ppm;
use App\Models\Workorder;
use App\Models\Project;
use App\Support\DashboardFilters;
use Illuminate\Http\Request;
use PDF;

class ReportController extends Controller
{
    /**
     * Reports Center filter panel. Rendered inside the real Nova layout via an
     * Inertia page (see /reports-center) that embeds this view, so it shows the
     * genuine Nova sidebar + navbar. Lets the admin pick a report type and apply
     * filters (period, zone, work-order type/status/priority) before printing.
     */
    public function center(Request $request)
    {
        $user = $request->user();
        abort_unless($user && ($user->hasRole('admin') || $user->hasRole('superadmin')), 403);

        return view('reports.center', [
            'sites' => DashboardFilters::availableSites(),
        ]);
    }

    public function monthly00()
    {
        // Example: collect your CMMS data
        $month          = now()->format('F Y');
        $ppmCount       = Ppm::whereMonth('created_at', now()->month)->count();
        $equipmentCount = Equipment::count();
        $workorderCount = Workorder::whereMonth('created_at', now()->month)->count();

        // Example for department chart
        // $tasksPerDept = Workorder::selectRaw('department, count(*) as total')
        //     ->groupBy('department')
        //     ->pluck('total','department')
        //     ->toArray();
        $tasksPerDept = ["Emergency" => 5, "Surgery" => 7, "Radiology" => 9, "ICU" => 16, "Pharmacy" => 20];
        // pass to view
        // return view('reports.monthly', [
        //     'month' => $month,
        //     'ppmCount' => $ppmCount,
        //     'equipmentCount' => $equipmentCount,
        //     'workorderCount' => $workorderCount,
        //     'tasksPerDept' => $tasksPerDept,
        // ]);
        $workorders = Workorder::latest()->take(10)->get();
        $data       = [
            'month'          => $month,
            'ppmCount'       => $ppmCount,
            'equipmentCount' => $equipmentCount,
            'workorderCount' => $workorderCount,
            'tasksPerDept'   => $tasksPerDept,
            'workorders'     => $workorders,
        ];
        $pdf = PDF::loadView('reports.monthly', $data);

        // Option 1: Force download
        return $pdf->download('Monthly_Maintenance_Report_' . now()->format('Y_m') . '.pdf');
    }

    public function monthly()
    {
        $labels = [];
        $values = [];
        foreach (Department::all() as $dep) {
            $labels[] = $dep->name_en;
            $values[] = Equipment::where('department_id', $dep->id)->count();
        }

        $data = [
            'title'  => 'Equipment Status Report',
            // 'labels' => ['Jan', 'Feb', 'Mar', 'Apr', 'May'],
            // 'values' => [10, 20, 15, 30, 25],
            'labels' => $labels,
            'values' => $values,
        ];

      // Build chart image using QuickChart.io
        $data['chart_url'] = 'https://quickchart.io/chart?c=' . urlencode(json_encode([
            'type'    => 'horizontalBar',
            'data'    => [
                'labels'   => $data['labels'],
                'datasets' => [[
                    'label'           => 'Equipment Count',
                    'data'            => $data['values'],
                    'backgroundColor' => 'rgba(54, 162, 235, 0.6)',
                ]],
            ],
            'options' => [
                'plugins' => ['legend' => ['display' => false]],
                'scales'  => ['y' => ['beginAtZero' => true]],
            ],
        ]));

        // Generate PDF
        // $pdf = PDF::loadView('reports.chart', $data);
        // return $pdf->download('equipment_report.pdf');

        $pdf = PDF::loadView('reports.monthly', $data);

        // Option 1: Force download
        return $pdf->download('Monthly_Maintenance_Report_' . now()->format('Y_m') . '.pdf');
    }
    public function monthly2()
    {
        // Example: collect your CMMS data
        $month          = now()->format('F Y');
        $ppmCount       = Ppm::whereMonth('created_at', now()->month)->count();
        $equipmentCount = Equipment::count();
        $workorderCount = Workorder::whereMonth('created_at', now()->month)->count();

        // Example for department chart
        // $tasksPerDept = Workorder::selectRaw('department, count(*) as total')
        //     ->groupBy('department')
        //     ->pluck('total','department')
        //     ->toArray();
        $tasksPerDept = ["Emergency" => 5, "Surgery" => 7, "Radiology" => 9, "ICU" => 16, "Pharmacy" => 20];
        // pass to view
        // return view('reports.monthly', [
        //     'month' => $month,
        //     'ppmCount' => $ppmCount,
        //     'equipmentCount' => $equipmentCount,
        //     'workorderCount' => $workorderCount,
        //     'tasksPerDept' => $tasksPerDept,
        // ]);
        $totalWorkorders = 42;
        $completionRate  = '86%';
        $avgResponse     = '2.3 h';
        $totalCost       = '12,540 SAR';
        $workorders      = Workorder::latest()->take(10)->get();
        $data            = [
            'month'           => $month,
            'ppmCount'        => $ppmCount,
            'equipmentCount'  => $equipmentCount,
            'workorderCount'  => $workorderCount,
            'tasksPerDept'    => $tasksPerDept,
            'workorders'      => $workorders,
            'totalWorkorders' => $totalWorkorders,
            'completionRate'  => $completionRate,
            'avgResponse'     => $avgResponse,
            'totalCost'       => $totalCost,

        ];
        $pdf = PDF::loadView('reports.monthly2', $data);

        // Option 1: Force download
        return $pdf->download('Monthly_Maintenance_Report_' . now()->format('Y_m') . '.pdf');
    }

    public function monthly3()
    {
        // Example: collect your CMMS data
        $month          = now()->format('F Y');
        $ppmCount       = Ppm::whereMonth('created_at', now()->month)->count();
        $equipmentCount = Equipment::count();
        $workorderCount = Workorder::whereMonth('created_at', now()->month)->count();

        // Example for department chart
        // $tasksPerDept = Workorder::selectRaw('department, count(*) as total')
        //     ->groupBy('department')
        //     ->pluck('total','department')
        //     ->toArray();
        $tasksPerDept = ["Emergency" => 5, "Surgery" => 7, "Radiology" => 9, "ICU" => 16, "Pharmacy" => 20];
        // pass to view
        // return view('reports.monthly', [
        //     'month' => $month,
        //     'ppmCount' => $ppmCount,
        //     'equipmentCount' => $equipmentCount,
        //     'workorderCount' => $workorderCount,
        //     'tasksPerDept' => $tasksPerDept,
        // ]);
        $workorders = Workorder::latest()->take(10)->get();
        $data       = [
            'month'          => $month,
            'ppmCount'       => $ppmCount,
            'equipmentCount' => $equipmentCount,
            'workorderCount' => $workorderCount,
            'tasksPerDept'   => $tasksPerDept,
            'workorders'     => $workorders,
        ];
        $pdf = PDF::loadView('reports.monthly3', $data);

        // Option 1: Force download
        return $pdf->download('Monthly_Maintenance_Report_' . now()->format('Y_m') . '.pdf');
    }

    public function monthly4()
    {
        // Example: collect your CMMS data
        $month          = now()->format('F Y');
        $ppmCount       = Ppm::whereMonth('created_at', now()->month)->count();
        $equipmentCount = Equipment::count();
        $workorderCount = Workorder::whereMonth('created_at', now()->month)->count();

        // Example for department chart
        // $tasksPerDept = Workorder::selectRaw('department, count(*) as total')
        //     ->groupBy('department')
        //     ->pluck('total','department')
        //     ->toArray();
        $tasksPerDept = ["Emergency" => 5, "Surgery" => 7, "Radiology" => 9, "ICU" => 16, "Pharmacy" => 20];
        // pass to view
        // return view('reports.monthly', [
        //     'month' => $month,
        //     'ppmCount' => $ppmCount,
        //     'equipmentCount' => $equipmentCount,
        //     'workorderCount' => $workorderCount,
        //     'tasksPerDept' => $tasksPerDept,
        // ]);
        $totalWorkorders = 42;
        $completionRate  = '86%';
        $avgResponse     = '2.3 h';
        $totalCost       = '12,540 SAR';
        $workorders      = Workorder::latest()->take(10)->get();
        $data            = [
            'month'           => $month,
            'ppmCount'        => $ppmCount,
            'equipmentCount'  => $equipmentCount,
            'workorderCount'  => $workorderCount,
            'tasksPerDept'    => $tasksPerDept,
            'workorders'      => $workorders,
            'totalWorkorders' => $totalWorkorders,
            'completionRate'  => $completionRate,
            'avgResponse'     => $avgResponse,
            'totalCost'       => $totalCost,

        ];
        $pdf = PDF::loadView('reports.monthly4', $data);

        // Option 1: Force download
        return $pdf->download('Monthly_Maintenance_Report_' . now()->format('Y_m') . '.pdf');
    }

    public function monthly5()
    {

        $data = [
            'title'  => 'Equipment Status Report',
            'labels' => ['Jan', 'Feb', 'Mar', 'Apr', 'May'],
            'values' => [10, 20, 15, 30, 25],
        ];

        // Build chart image using QuickChart.io
        $data['chart_url'] = 'https://quickchart.io/chart?c=' . urlencode(json_encode([
            'type'    => 'bar',
            'data'    => [
                'labels'   => $data['labels'],
                'datasets' => [[
                    'label'           => 'Equipment Count',
                    'data'            => $data['values'],
                    'backgroundColor' => 'rgba(54, 162, 235, 0.6)',
                ]],
            ],
            'options' => [
                'plugins' => ['legend' => ['display' => false]],
                'scales'  => ['y' => ['beginAtZero' => true]],
            ],
        ]));

      // Generate PDF
      // $pdf = PDF::loadView('reports.chart', $data);
      // return $pdf->download('equipment_report.pdf');

        $pdf = PDF::loadView('reports.monthly5', $data);

        // Option 1: Force download
        return $pdf->download('Monthly_Maintenance_Report_' . now()->format('Y_m') . '.pdf');
    }
    public function test()
    {
        // Example: collect your CMMS data
        $month          = now()->format('F Y');
        $ppmCount       = Ppm::whereMonth('created_at', now()->month)->count();
        $equipmentCount = Equipment::count();
        $workorderCount = Workorder::whereMonth('created_at', now()->month)->count();

        // Example for department chart
        // $tasksPerDept = Workorder::selectRaw('department, count(*) as total')
        //     ->groupBy('department')
        //     ->pluck('total','department')
        //     ->toArray();
        $tasksPerDept = ["Emergency" => 5, "Surgery" => 7, "Radiology" => 9, "ICU" => 16, "Pharmacy" => 20];
        // pass to view
        // return view('reports.monthly', [
        //     'month' => $month,
        //     'ppmCount' => $ppmCount,
        //     'equipmentCount' => $equipmentCount,
        //     'workorderCount' => $workorderCount,
        //     'tasksPerDept' => $tasksPerDept,
        // ]);
        $departments = Department::all();
        $workorders  = Workorder::latest()->take(10)->get();
        $data        = [
            'month'          => $month,
            'ppmCount'       => $ppmCount,
            'equipmentCount' => $equipmentCount,
            'workorderCount' => $workorderCount,
            'tasksPerDept'   => $tasksPerDept,
            'workorders'     => $workorders,
            'departments'    => $departments,

        ];
        $pdf = PDF::loadView('reports.test', $data);

        // Option 1: Force download
        return $pdf->download('Monthly_Maintenance_Report_' . now()->format('Y_m') . '.pdf');
    }

      public function delayedwo()
      {
          $project = Project::first();

            $workorders = Workorder::where('type','Corrective')->where('wo_status' , '!=','Closed')->where('wo_date','<', date('Y-m-d',strtotime('-5 days')) )->get();

            $data = ['workorders' => $workorders, 'project' => $project];
            $pdf  = PDF::loadView('reports.workorderslist',
                $data,
                [],
                [
                    'title'       => 'workorders',
                    'orientation' => 'L',
                ]);

          
            //  $pdf = PDF::loadView('reports.workorderslist', $data);

               return $pdf->download('Delayed workorders_' . now()->format('Y_m') . '.pdf');

      }

       public function urgentwo()
      {
             $project = Project::first();

            $workorders = Workorder::where('type','Corrective')->where('wo_status' , '!=','Closed')->where('priority', 'Urgent')->get();

            $data = ['workorders' => $workorders, 'project' => $project];
            $pdf  = PDF::loadView('reports.urgentworkorderslist',
                $data,
                [],
                [
                    'title'       => 'workorders',
                    'orientation' => 'L',
                ]);

          
            //  $pdf = PDF::loadView('reports.workorderslist', $data);

               return $pdf->download('Urgent Workorders_' . now()->format('Y_m') . '.pdf');
      }

       public function warrantyeq()
      {
            $project = Project::first();

            $equipments = Equipment::where('warranty_end_date','>', date('Y-m-d'))->where('retire',false)->get();

            $data = ['equipments' => $equipments, 'project' => $project];
            $pdf  = PDF::loadView('reports.equipmentlist',
                $data,
                [],
                [
                    'title'       => 'equipment',
                    'orientation' => 'L',
                ]);

           
            //  $pdf = PDF::loadView('reports.equipmentlist', $data);

               return $pdf->download('Equipment Under Warranty_' . now()->format('Y_m') . '.pdf');
      }

    public function workordersReport(Request $request)
    {
        $startDate = $request->get('start_date', now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->get('end_date', now()->endOfMonth()->format('Y-m-d'));
        
        $workorders = Workorder::whereBetween('wo_date', [$startDate, $endDate])
            ->with(['equipment', 'engineer', 'user'])
            ->orderBy('wo_date', 'desc')
            ->get();

        $stats = [
            'total' => $workorders->count(),
            'corrective' => $workorders->where('type', 'Corrective')->count(),
            'ppm' => $workorders->where('type', 'PPM')->count(),
            'supply' => $workorders->where('type', 'Supply')->count(),
            'services' => $workorders->where('type', 'Services')->count(),
            'closed' => $workorders->where('wo_status', 'Closed')->count(),
            'open' => $workorders->whereNotIn('wo_status', ['Closed'])->count(),
        ];

        $data = [
            'title' => 'Workorders Report',
            'start_date' => $startDate,
            'end_date' => $endDate,
            'workorders' => $workorders,
            'stats' => $stats,
            'system_name' => 'MOI - Forensic Laboratory Maintenance',
        ];

        $pdf = PDF::loadView('reports.workorders', $data);
        return $pdf->download('Workorders_Report_' . $startDate . '_to_' . $endDate . '.pdf');
    }

    public function equipmentReport(Request $request)
    {
        $siteId = $request->get('site_id');
        $departmentId = $request->get('department_id');
        $status = $request->get('status');

        $query = Equipment::with(['site', 'department', 'equipname', 'manufacturer']);

        if ($siteId) {
            $query->where('site_id', $siteId);
        }
        if ($departmentId) {
            $query->where('department_id', $departmentId);
        }
        if ($status) {
            $query->where('eq_status', $status === 'working');
        }
        if ($request->boolean('warranty')) {
            $query->where('warranty_end_date', '>', date('Y-m-d'))->where('retire', false);
        }

        $equipments = $query->orderBy('code')->get();

        $stats = [
            'total' => $equipments->count(),
            'working' => $equipments->filter(fn($e) => $e->equipment_status === 'Working')->count(),
            'under_maintenance' => $equipments->filter(fn($e) => $e->equipment_status === 'Under Maintenance')->count(),
            'retired' => $equipments->filter(fn($e) => $e->equipment_status === 'Retired')->count(),
            'warranty' => $equipments->filter(fn($e) => $e->warranty && $e->warranty_end_date && $e->warranty_end_date->isFuture())->count(),
        ];

        $data = [
            'title' => 'Equipment Report',
            'equipments' => $equipments,
            'stats' => $stats,
            'system_name' => 'MOI - Forensic Laboratory Maintenance',
        ];

        if ($request->input('format') === 'xlsx') {
            $rows = [];
            foreach ($equipments->values() as $i => $eq) {
                $rows[] = [
                    $i + 1,
                    $eq->code,
                    $eq->equipname->name_en ?? null,
                    $eq->manufacturer->name_en ?? null,
                    $eq->model,
                    $eq->serial_number,
                    $eq->site->name_en ?? null,
                    $eq->department->name_en ?? null,
                    $eq->equipment_status,
                    $eq->warranty_end_date ? \Carbon\Carbon::parse($eq->warranty_end_date)->format('Y-m-d') : null,
                ];
            }

            return \Maatwebsite\Excel\Facades\Excel::download(new \App\Exports\ArrayReportExport(
                ['#', 'Code / الكود', 'Device / اسم الجهاز', 'Manufacturer / الشركة المصنعة', 'Model / الموديل', 'Serial / الرقم التسلسلي',
                    'Site / الموقع', 'Department / القسم', 'Status / الحالة', 'Warranty ends / نهاية الضمان'],
                $rows
            ), 'Equipment_Report_' . now()->format('Y_m_d') . '.xlsx');
        }

        $pdf = PDF::loadView('reports.equipment', $data);
        return $pdf->download('Equipment_Report_' . now()->format('Y_m_d') . '.pdf');
    }

    public function consumablesReport(Request $request)
    {
        $startDate = $request->get('start_date', now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->get('end_date', now()->endOfMonth()->format('Y-m-d'));

        $inkRequests = \App\Models\InkRequest::whereBetween('created_at', [$startDate, $endDate])->get();
        $gasRequests = \App\Models\GasRequest::whereBetween('created_at', [$startDate, $endDate])->get();
        $techRequests = \App\Models\TechConsumableRequest::whereBetween('created_at', [$startDate, $endDate])->get();

        $data = [
            'title' => 'Consumables Report',
            'start_date' => $startDate,
            'end_date' => $endDate,
            'ink_requests' => $inkRequests,
            'gas_requests' => $gasRequests,
            'tech_requests' => $techRequests,
            'stats' => [
                'ink_total' => $inkRequests->count(),
                'gas_total' => $gasRequests->count(),
                'tech_total' => $techRequests->count(),
            ],
            'system_name' => 'MOI - Forensic Laboratory Maintenance',
        ];

        if ($request->input('format') === 'xlsx') {
            $rows = [];
            foreach ($inkRequests as $req) {
                $rows[] = ['Ink / حبر', $req->request_no ?? $req->id, optional($req->created_at)->format('Y-m-d'),
                    trim(($req->ink_type == 'device' ? 'جهاز' : 'مكتب') . ' ' . ($req->ink_color ?? '')), $req->quantity,
                    $req->ink_type == 'device' ? ($req->equipment->code ?? null) : $req->beneficiary_name, $req->status];
            }
            foreach ($gasRequests as $req) {
                $rows[] = ['Gas / غاز', $req->request_no ?? $req->id, optional($req->created_at)->format('Y-m-d'),
                    $req->gas_type, $req->quantity, $req->equipment->code ?? null, $req->status];
            }
            foreach ($techRequests as $req) {
                $rows[] = ['Consumable / مستهلك', $req->request_no ?? $req->id, optional($req->created_at)->format('Y-m-d'),
                    $req->consumable_name, $req->quantity, $req->equipment->code ?? null, $req->status];
            }

            return \Maatwebsite\Excel\Facades\Excel::download(new \App\Exports\ArrayReportExport(
                ['Kind / النوع', 'Request no. / رقم الطلب', 'Date / التاريخ', 'Item / الصنف', 'Qty / الكمية', 'Device or beneficiary / المعدة أو المستفيد', 'Status / الحالة'],
                $rows
            ), 'Consumables_Report_' . $startDate . '_to_' . $endDate . '.xlsx');
        }

        $pdf = PDF::loadView('reports.consumables', $data);
        return $pdf->download('Consumables_Report_' . $startDate . '_to_' . $endDate . '.pdf');
    }

    public function engineersReport(Request $request)
    {
        $startDate = $request->get('start_date', now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->get('end_date', now()->endOfMonth()->format('Y-m-d'));
        $siteId = $request->get('site_id');

        $engineers = \App\Models\Engineer::with('user')->get();

        $data = [];
        foreach ($engineers as $engineer) {
            $workorders = Workorder::where('engineer_id', $engineer->id)
                ->whereBetween('wo_date', [$startDate, $endDate])
                ->when($siteId, fn ($q) => $q->where(function ($qq) use ($siteId) {
                    $qq->where('site_id', $siteId)
                       ->orWhereHas('equipment', fn ($e) => $e->where('site_id', $siteId));
                }))
                ->get();

            $completed = $workorders->whereIn('wo_status', ['Closed', 'Complete'])->count();
            $total = $workorders->count();

            $data[] = [
                'engineer' => $engineer,
                'total_workorders' => $total,
                'completed' => $completed,
                'completion_rate' => $total > 0 ? round(($completed / $total) * 100, 1) : 0,
                'workorders' => $workorders,
            ];
        }

        $reportData = [
            'title' => 'Engineers Performance Report',
            'start_date' => $startDate,
            'end_date' => $endDate,
            'engineers_data' => $data,
            'system_name' => 'MOI - Forensic Laboratory Maintenance',
        ];

        if ($request->input('format') === 'xlsx') {
            $rows = [];
            foreach ($data as $row) {
                $rows[] = [
                    $row['engineer']->name_ar ?: $row['engineer']->name_en,
                    $row['engineer']->site->name_en ?? null,
                    $row['total_workorders'],
                    $row['completed'],
                    $row['total_workorders'] - $row['completed'],
                    $row['completion_rate'],
                ];
            }

            return \Maatwebsite\Excel\Facades\Excel::download(new \App\Exports\ArrayReportExport(
                ['Engineer / المهندس', 'Site / المنطقة', 'Work orders / أوامر العمل', 'Completed / المكتمل', 'Open / المفتوح', 'Completion % / نسبة الإنجاز'],
                $rows
            ), 'Engineers_Performance_Report_' . $startDate . '_to_' . $endDate . '.xlsx');
        }

        $pdf = PDF::loadView('reports.engineers', $reportData);
        return $pdf->download('Engineers_Performance_Report_' . $startDate . '_to_' . $endDate . '.pdf');
    }
}

<?php

namespace App\Http\Controllers;

use App\Services\MonthlyReport;
use App\Support\Access;
use Carbon\CarbonImmutable;

class ReportController extends Controller
{
    /** Versiunea de tipărit a raportului lunar (Ctrl+P → „Salvează ca PDF”). */
    public function print(string $month, MonthlyReport $report)
    {
        if (! auth()->check() || ! auth()->user()->canAccessPanel(filament()->getPanel('admin'))) {
            return redirect('/admin/login');
        }
        abort_unless(\App\Support\Features::on('raport'), 404);
        abort_unless(preg_match('/^\d{4}-\d{2}$/', $month), 404);

        $r = $report->build(
            CarbonImmutable::createFromFormat('Y-m-d', $month.'-01')->startOfDay(),
            Access::isLimited() && request('scope', 'mine') === 'mine' ? Access::groupIds() : null,
        );

        return view('raport.print', ['r' => $r]);
    }
}

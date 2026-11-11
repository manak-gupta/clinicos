<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\AccessLog;
use App\Models\Patient;
use Illuminate\View\View;

/**
 * Admin view of who accessed which patient's clinical records (DPDP accountability).
 */
class AccessLogController extends Controller
{
    public function __invoke(): View
    {
        $logs = AccessLog::with('user')->latest('created_at')->limit(200)->get();
        $patients = Patient::whereIn('id', $logs->where('subject_type', Patient::class)->pluck('subject_id'))->pluck('name', 'id');

        return view('app.access-log', ['logs' => $logs, 'patients' => $patients]);
    }
}

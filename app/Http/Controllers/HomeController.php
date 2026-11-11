<?php

namespace App\Http\Controllers;

use App\Models\Clinic;
use Illuminate\View\View;

/**
 * Product landing page: what ClinicOS is, plus links to the demo clinics' public sites.
 */
class HomeController extends Controller
{
    public function __invoke(): View
    {
        return view('home', [
            'clinics' => Clinic::withCount('doctors')->orderBy('name')->get(),
            'demo' => config('clinicos.demo'),
        ]);
    }
}

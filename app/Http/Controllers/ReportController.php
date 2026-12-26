<?php

namespace App\Http\Controllers;

use App\Models\Person;
use App\Support\Report;

/** The page for a doctor visit. It can be printed or saved as a PDF. */
class ReportController extends Controller
{
    public function __invoke(Person $person)
    {
        return view('report', ['report' => Report::for($person)]);
    }
}

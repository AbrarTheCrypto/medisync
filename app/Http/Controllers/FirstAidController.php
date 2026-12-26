<?php

namespace App\Http\Controllers;

use App\Support\FirstAid;

/** First aid and health tips. Open to everyone: nobody should have to log in first when somebody can not breathe. */
class FirstAidController extends Controller
{
    public function index()
    {
        return view('first-aid.index', ['groups' => FirstAid::all()->groupBy('group')]);
    }

    public function show(string $topic)
    {
        return view('first-aid.show', ['topic' => FirstAid::find($topic) ?? abort(404)]);
    }
}

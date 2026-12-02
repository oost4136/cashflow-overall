<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Activity;

class ActivityController extends Controller
{
    public function index()
    {
        $activities = Activity::with('admin')->latest()->paginate(30);

        return view('admin.activities', compact('activities'));
    }
}

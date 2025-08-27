<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class DashboardController extends Controller
{
    //
    public function index()
    {
        // Logic to handle the transcription index page
        return view('dashboard.index');
    }
}

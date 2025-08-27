<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class SettingsController extends Controller
{
    //
    public function index()
    {
        // Logic to handle the transcription index page
        return view('settings.index');
    }
}

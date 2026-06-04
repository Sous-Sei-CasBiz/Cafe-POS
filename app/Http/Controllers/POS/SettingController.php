<?php

namespace App\Http\Controllers\POS;

use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

class SettingController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('POS/Settings');
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Modem;

class ModemController extends Controller
{
    public function index()
    {
        $modems = Modem::with(['node', 'imei'])->get();

        return view('admin.modem.index', compact('modems'));
    }
}

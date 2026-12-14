<?php

namespace App\Http\Controllers\Super;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;

class AuditController extends Controller
{
    public function index()
    {
        return $this->responsView('super.audit', ['logs' => AuditLog::with('user')->latest('id')->paginate(40)]);
    }
}

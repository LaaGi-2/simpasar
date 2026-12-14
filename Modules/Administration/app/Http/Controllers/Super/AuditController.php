<?php

namespace Modules\Administration\Http\Controllers\Super;

use App\Http\Controllers\Controller;
use Modules\Core\Models\AuditLog;

class AuditController extends Controller
{
    public function index()
    {
        return $this->responsView('administration::super.audit', ['logs' => AuditLog::with('user')->latest('id')->paginate(40)]);
    }
}

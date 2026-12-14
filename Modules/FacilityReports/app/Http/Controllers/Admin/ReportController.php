<?php

namespace Modules\FacilityReports\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Modules\FacilityReports\Models\FacilityReport;
use Modules\Core\Services\AuditLogger;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function index()
    {
        $p = $this->idPasarAdmin();
        $list = FacilityReport::with('merchant', 'slot.zone', 'photos')
            ->whereHas('slot.zone', fn ($q) => $q->where('id_pasar', $p))->latest('id')->paginate(20);

        return $this->responsView('facilityreports::admin.laporan', ['list' => $list]);
    }

    public function update(Request $r, FacilityReport $report)
    {
        abort_unless($report->slot?->zone->id_pasar === $this->idPasarAdmin(), 403);
        $d = $r->validate(['status' => 'required|in:diproses,selesai,ditolak']);
        $lama = ['status' => $report->status];
        $report->update($d + ['ditangani_oleh' => $r->user()->id, 'diselesaikan_pada' => $d['status'] === 'selesai' ? now() : null]);
        AuditLogger::catat('laporan.status', $report, $lama, $d);

        return $this->responsBerhasil('Status laporan diperbarui.', $report);
    }
}

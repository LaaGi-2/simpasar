<?php

namespace Modules\Rental\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Modules\Rental\Models\RentalRequest;
use Modules\Rental\Services\RentalService;
use Illuminate\Http\Request;

class RequestController extends Controller
{
    public function __construct(private RentalService $rental)
    {
    }

    public function index(Request $r)
    {
        $p = $this->idPasarAdmin();
        $status = $r->query('status', 'tertunda');
        $list = RentalRequest::with('user.merchant', 'slot.zone', 'skrd')
            ->whereHas('slot.zone', fn ($q) => $q->where('id_pasar', $p))
            ->when($status !== 'semua', fn ($q) => $q->where('status', $status))
            ->latest('id')->paginate(20)->withQueryString();

        return $this->responsView('rental::admin.pengajuan', ['list' => $list, 'status' => $status]);
    }

    public function setujui(Request $r, RentalRequest $rentalRequest)
    {
        $this->idPasarAdmin();

        return $this->jalankan(fn () => $this->rental->setujui($rentalRequest, $r->user()), 'Disetujui. NPWRD & SKRD diterbitkan.');
    }

    public function tolak(Request $r, RentalRequest $rentalRequest)
    {
        $this->idPasarAdmin();
        $d = $r->validate(['alasan' => 'required|string|max:500']);

        return $this->jalankan(fn () => $this->rental->tolak($rentalRequest, $r->user(), $d['alasan']), 'Permohonan ditolak.');
    }
}

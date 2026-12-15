<?php

namespace Modules\Billing\Http\Controllers\Pedagang;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\Billing\Models\SkrdDocument;

class TagihanController extends Controller
{
    public function __invoke(Request $request)
    {
        $lunas = $request->query('status') === 'lunas';
        $merchant = $request->user()->merchant;
        $tagihan = $merchant
            ? SkrdDocument::where('id_pedagang', $merchant->id)
                ->where('status', $lunas ? 'dibayar' : 'belum_dibayar')
                ->latest('awal_periode')->latest('id')->get()
            : collect();

        return $this->responsView('billing::pedagang.tagihan', ['tagihan' => $tagihan, 'lunas' => $lunas]);
    }
}

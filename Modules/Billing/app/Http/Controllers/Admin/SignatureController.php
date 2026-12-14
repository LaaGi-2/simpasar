<?php

namespace Modules\Billing\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Modules\Core\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SignatureController extends Controller
{
    public function edit()
    {
        $path = request()->user()->path_tanda_tangan;
        $hasSignature = $path !== null && Storage::disk('local')->exists($path);

        return $this->responsView('billing::admin.tanda-tangan', ['hasSignature' => $hasSignature]);
    }

    public function preview(Request $request)
    {
        $path = $request->user()->path_tanda_tangan;
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, ['Cache-Control' => 'private, no-store']);
    }

    /** Tanda tangan disimpan di disk PRIVATE. SKRD lama memakai salinan snapshot sendiri. */
    public function update(Request $r)
    {
        $r->validate(['tanda_tangan' => 'required|image|mimes:png,jpg,jpeg|max:1024']);
        $u = $r->user();
        $path = Storage::disk('local')->putFile('tanda-tangan', $r->file('tanda_tangan'));
        $u->update(['path_tanda_tangan' => $path, 'tanda_tangan_diperbarui_pada' => now()]);
        AuditLogger::catat('admin.tanda_tangan', $u);

        return $this->responsBerhasil('Tanda tangan diperbarui.', [
            'path_tanda_tangan' => $path,
            'tanda_tangan_diperbarui_pada' => $u->tanda_tangan_diperbarui_pada,
        ]);
    }
}

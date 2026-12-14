<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SignatureController extends Controller
{
    public function edit()
    {
        return $this->responsView('admin.tanda-tangan', []);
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

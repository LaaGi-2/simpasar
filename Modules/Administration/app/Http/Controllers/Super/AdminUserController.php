<?php

namespace Modules\Administration\Http\Controllers\Super;

use App\Http\Controllers\Controller;
use Modules\Market\Models\Market;
use Modules\Auth\Models\User;
use Modules\Core\Services\AuditLogger;
use Illuminate\Http\Request;

class AdminUserController extends Controller
{
    public function index()
    {
        return $this->responsView('administration::super.admin', [
            'admins' => User::role('admin')->with('market')->orderBy('nama')->get(),
            'pasar' => Market::where('status', 'aktif')->orderBy('nama')->get(),
        ]);
    }

    public function store(Request $r)
    {
        $d = $r->validate([
            'nama' => 'required|max:100', 'email' => 'required|email|unique:users,email', 'telepon' => 'nullable|max:20|unique:users,telepon',
            'password' => 'required|min:8', 'id_pasar' => 'required|exists:markets,id',
        ]);
        $u = User::create(['nama' => $d['nama'], 'email' => $d['email'], 'telepon' => $d['telepon'] ?? null, 'kata_sandi' => $d['password'], 'id_pasar' => $d['id_pasar']]);
        $u->assignRole('admin');
        AuditLogger::catat('admin.dibuat', $u, null, ['email' => $u->email, 'id_pasar' => $u->id_pasar]);

        return $this->responsBerhasil('Admin Pasar dibuat.', $u, 201);
    }
}

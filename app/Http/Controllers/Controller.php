<?php

namespace App\Http\Controllers;

use Modules\Core\Exceptions\DomainException;
use Closure;

abstract class Controller
{
    /** Jalankan aksi bisnis; pelanggaran aturan -> kembali dengan pesan error ramah. */
    protected function jalankan(Closure $aksi, string $pesanSukses, ?string $ke = null)
    {
        try {
            $hasil = $aksi();
        } catch (DomainException $e) {
            return $this->responsGagal($e->getMessage());
        }

        if (request()->expectsJson()) {
            return $this->responsBerhasil($pesanSukses, $hasil);
        }

        return ($ke ? redirect($ke) : back())->with('ok', $pesanSukses);
    }

    protected function responsView(string $view, array $data)
    {
        return request()->expectsJson()
            ? response()->json(['data' => $data])
            : view($view, $data);
    }

    protected function responsBerhasil(string $message, mixed $data = null, int $status = 200)
    {
        if (request()->expectsJson()) {
            $response = ['message' => $message];
            if ($data !== null) {
                $response['data'] = $data;
            }

            return response()->json($response, $status);
        }

        return back()->with('ok', $message);
    }

    protected function responsGagal(string $message, int $status = 422)
    {
        if (request()->expectsJson()) {
            return response()->json([
                'message' => $message,
                'errors' => ['aksi' => [$message]],
            ], $status);
        }

        return back()->withErrors(['aksi' => $message])->withInput();
    }

    protected function idPasarAdmin(): int
    {
        $id = auth()->user()->id_pasar;
        abort_if(! $id, 403, 'Akun admin belum terikat ke pasar.');

        return $id;
    }
}

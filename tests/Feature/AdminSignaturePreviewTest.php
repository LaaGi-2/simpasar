<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Concerns\MenyiapkanPasar;
use Tests\TestCase;

class AdminSignaturePreviewTest extends TestCase
{
    use MenyiapkanPasar, RefreshDatabase;

    public function test_admin_can_preview_the_saved_signature(): void
    {
        $this->siapkanPasar();

        $this->actingAs($this->admin)
            ->get(route('admin.ttd'))
            ->assertOk()
            ->assertSee(route('admin.ttd.preview'))
            ->assertDontSee('Sudah diunggah');

        $response = $this->actingAs($this->admin)->get(route('admin.ttd.preview'));

        $response->assertOk();
        $this->assertSame(
            Storage::disk('local')->get($this->admin->path_tanda_tangan),
            $response->streamedContent(),
        );
    }

    public function test_signature_preview_is_admin_only_and_returns_not_found_without_a_saved_file(): void
    {
        $this->siapkanPasar();

        $this->actingAs($this->buatPedagang())
            ->get(route('admin.ttd.preview'))
            ->assertForbidden();

        $this->admin->update(['path_tanda_tangan' => null]);

        $this->actingAs($this->admin)
            ->get(route('admin.ttd.preview'))
            ->assertNotFound();
    }
}

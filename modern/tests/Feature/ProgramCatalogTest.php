<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class ProgramCatalogTest extends TestCase
{
    public function test_framework_boots(): void
    {
        $this->get('/up')->assertOk();
    }

    public function test_catalog_matches_active_legacy_rows(): void
    {
        // Read-only: no fixtures, migrations or destructive test traits.
        $expected = DB::table('program_prices')->where('aktif', 1)->orderBy('id')->get()
            ->map(static fn (object $row): array => [
                'program' => (string) $row->program,
                'metode' => (string) $row->metode,
                'harga' => (int) $row->harga,
                'harga_per_jam' => $row->harga_per_jam === null ? null : (int) $row->harga_per_jam,
                'durasi_menit' => $row->durasi_menit === null ? null : (int) $row->durasi_menit,
                'durasi_label' => (string) $row->durasi_label,
                'min_peserta' => (int) $row->min_peserta,
            ])->all();

        $this->assertNotEmpty($expected, 'Run the legacy SQL migrations on the disposable test database first.');
        $this->getJson('/api/v1/programs')->assertOk()->assertExactJson(['data' => $expected]);
        $this->postJson('/api/v1/programs', [])->assertStatus(405);
    }
}

<?php
namespace Tests\Feature;
use App\Livewire\ProgramCatalog;
use Livewire\Livewire;
use Tests\TestCase;

final class FrontendTest extends TestCase
{
    public function test_public_catalog_and_livewire_filter():void
    {
        $this->get('/')->assertOk()->assertSee('Program Kursus Bahasa Arab')->assertSee('Ingin Paham')->assertSee('Program Al-Mutqon')->assertSee('Kurikulum Berjenjang')->assertSee('Apa Kata Mereka Tentang Al-Mutqon?')->assertSee('Ikuti Perjalanan dan Cerita Kami')->assertSee('ALMUTQON');
        Livewire::test(ProgramCatalog::class)->assertSee('Rp99.000')
            ->set('program','offline')->assertSee('Rp636.000')->assertDontSee('Rp99.000');
    }
}

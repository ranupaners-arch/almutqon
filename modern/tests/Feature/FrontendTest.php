<?php
namespace Tests\Feature;
use App\Livewire\ProgramCatalog;
use Livewire\Livewire;
use Tests\TestCase;

final class FrontendTest extends TestCase
{
    public function test_public_catalog_and_livewire_filter():void
    {
        $this->get('/')->assertOk()->assertSee('Belajar bahasa Arab');
        Livewire::test(ProgramCatalog::class)->assertSee('Dauroh',false)
            ->set('program','offline')->assertDontSee('Dauroh',false);
    }
}

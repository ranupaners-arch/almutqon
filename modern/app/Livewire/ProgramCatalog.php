<?php
declare(strict_types=1);
namespace App\Livewire;

use App\Domain\Programs\ProgramCatalog as Catalog;
use Livewire\Component;

final class ProgramCatalog extends Component
{
    public string $program='all';

    public function render()
    {
        $rows=collect(app(Catalog::class)->activePrices());
        if(in_array($this->program,['offline','online','dauroh'],true))
            $rows=$rows->where('program',$this->program)->values();
        return view('livewire.program-catalog',['rows'=>$rows]);
    }
}

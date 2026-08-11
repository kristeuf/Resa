<?php

namespace App\Http\Livewire;

use Livewire\Component;
use Livewire\WithFileUploads;   // 👈 C’EST ICI
use Maatwebsite\Excel\Facades\Excel;
use App\Imports\ProductsImport;
use Illuminate\Support\Facades\Storage;

class ImportProducts extends Component
{
    use WithFileUploads;        // 👈 ET LÀ

    public $files = [];

    protected $rules = [
        'files.*' => 'file|max:20480',   // 20 Mo (20*1024)
    ];

    public function import()
    {
        $this->validate();

        // On prend le premier fichier
        $file = $this->files[0];

        // On stocke dans storage/app/public/imports-temp
        $path = $file->store('imports-temp', 'public');
        // $path = "imports-temp/01KB39SJNH630N0952NFC02DFV.xlsx"

        // Optionnel : vérifier que le fichier existe vraiment
        // logger(['exists' => Storage::disk('public')->exists($path), 'path' => $path]);

        // On lance l’import Laravel Excel sur le disk "public"
        Excel::import(
            new ProductsImport(),
            $path,
            'public'
        );

        session()->flash('success', 'Import terminé !');
    }

    public function render()
    {
        return view('livewire.import-products');
    }
}
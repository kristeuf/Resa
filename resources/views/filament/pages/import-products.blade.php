<x-filament-panels::page>
    <form wire:submit="import" class="space-y-6">
        {{ $this->form }}

        <div class="flex justify-end">
            <x-filament::button type="submit" icon="heroicon-o-arrow-up-tray">
                Lancer l'import
            </x-filament::button>
        </div>
    </form>

    <x-filament::section collapsible collapsed>
        <x-slot name="heading">Colonnes attendues</x-slot>

        <div class="prose prose-sm dark:prose-invert max-w-none">
            <p>
                La première ligne du fichier doit contenir les en-têtes suivants.
                Seule <code>ref</code> est obligatoire ; une ligne sans référence est ignorée.
            </p>
            <ul>
                <li><code>ref</code> — référence Navision, sert de clé de rapprochement</li>
                <li><code>name</code>, <code>name2</code> — désignation et complément</li>
                <li><code>prix_revient</code>, <code>prix_vente</code> — virgule ou point acceptés</li>
                <li><code>family</code>, <code>sous_family</code></li>
                <li>
                    Stocks :
                    @foreach (array_keys(\App\Models\Product::STOCK_COLUMNS) as $column)
                        <code>{{ $column }}</code>@if (! $loop->last), @endif
                    @endforeach
                </li>
            </ul>
            <p>
                Une référence déjà présente est mise à jour (prix et stocks), elle n'est pas dupliquée.
                Un export complet peut donc être rejoué à volonté.
            </p>
        </div>
    </x-filament::section>
</x-filament-panels::page>

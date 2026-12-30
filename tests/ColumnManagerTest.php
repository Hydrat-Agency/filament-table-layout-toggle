<?php

use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Hydrat\TableLayoutToggle\Concerns\HasToggleableTable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ViewErrorBag;
use Livewire\Component;
use Livewire\Livewire;

class ColumnManagerRecord extends Model
{
    protected $table = 'column_manager_records';

    protected $guarded = [];

    public $timestamps = false;
}

class ColumnManagerTable extends Component implements HasActions, HasSchemas, HasTable
{
    use HasToggleableTable;
    use InteractsWithActions;
    use InteractsWithSchemas;
    use InteractsWithTable;

    public function table(Table $table): Table
    {
        $columns = [
            TextColumn::make('name'),
            TextColumn::make('email')->toggleable(),
        ];

        return $table
            ->query(ColumnManagerRecord::query())
            ->columns($this->isGridLayout() ? [Stack::make($columns)] : $columns)
            ->contentGrid($this->isGridLayout() ? ['md' => 2] : null);
    }

    public function render(): string
    {
        return '<div>{{ $this->table }}</div>';
    }
}

beforeEach(function () {
    config()->set('app.key', 'base64:'.base64_encode(str_repeat('a', 32)));

    view()->share('errors', new ViewErrorBag);

    Schema::create('column_manager_records', function (Blueprint $table) {
        $table->id();
        $table->string('name');
        $table->string('email');
    });

    ColumnManagerRecord::create(['name' => 'Jane', 'email' => 'jane@example.com']);
});

it('only shows the column manager when the columns are not stacked', function () {
    Livewire::test(ColumnManagerTable::class)
        ->assertSeeHtml('fi-ta-col-manager')
        ->call('changeLayoutView')
        ->assertSee('jane@example.com')
        ->assertDontSeeHtml('fi-ta-col-manager')
        ->call('changeLayoutView')
        ->assertSeeHtml('fi-ta-col-manager');
});

it('hides the column manager when the grid layout is restored from local storage', function () {
    Livewire::test(ColumnManagerTable::class)
        ->set('layoutView', 'grid')
        ->assertSee('jane@example.com')
        ->assertDontSeeHtml('fi-ta-col-manager');
});

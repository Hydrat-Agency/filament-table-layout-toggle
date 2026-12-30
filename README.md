![Table layout toggle: switch any Filament table between list and grid](https://raw.githubusercontent.com/Hydrat-Agency/filament-table-layout-toggle/main/art/cover.jpg)

# Table Layout Toggle for Filament

[![Latest Version on Packagist](https://img.shields.io/packagist/v/hydrat/filament-table-layout-toggle.svg?style=flat-square)](https://packagist.org/packages/hydrat/filament-table-layout-toggle)
[![Total Downloads](https://img.shields.io/packagist/dt/hydrat/filament-table-layout-toggle.svg?style=flat-square)](https://packagist.org/packages/hydrat/filament-table-layout-toggle)
[![Filament Version](https://img.shields.io/badge/Filament-4.x%20%7C%205.x-blue.svg?style=flat-square)](https://filamentphp.com)
[![Software License](https://img.shields.io/badge/license-MIT-brightgreen.svg?style=flat-square)](LICENSE.md)
[![Plumb score](https://plumbphp.dev/badges/hydrat/filament-table-layout-toggle/composite.svg)](https://plumbphp.dev/packages/hydrat/filament-table-layout-toggle)
[![Scanned by Plumb](https://plumbphp.dev/badges/hydrat/filament-table-layout-toggle/scanned.svg)](https://plumbphp.dev/packages/hydrat/filament-table-layout-toggle)

Add a button to your Filament tables that lets users switch between a **list** and a **grid** layout. The list keeps headers and sorting close at hand on desktop, while the grid is easier to read on mobile.

- Works in panels and in standalone tables
- Remembers each user's choice, in local storage or in your cache
- Can start mobile visitors on the grid
- Lets you place, restyle or replace the toggle button

| List | Grid |
| --- | --- |
| ![A table in list layout](https://github.com/Hydrat-Agency/filament-table-layout-toggle/assets/11785727/72035a42-4439-4317-9266-e4a6cd1a757a) | ![The same table in grid layout](https://github.com/Hydrat-Agency/filament-table-layout-toggle/assets/11785727/56d0ecc8-07b9-459a-b045-c5916adfa703) |

[Watch the demo video](https://github.com/Hydrat-Agency/filament-table-layout-toggle/assets/11785727/b177a0fd-d263-4054-a05f-e6a597554d0f)

## Contents

- [Requirements](#requirements)
- [Quick start](#quick-start)
- [Standalone tables](#standalone-tables)
- [Configuration](#configuration)
- [Customization](#customization)
- [Troubleshooting](#troubleshooting)

## Requirements

- PHP 8.2+
- Laravel 11.28+
- Filament 4.2+ or 5.x

## Quick start

These steps are for tables inside a Filament panel. For tables outside a panel, see [Standalone tables](#standalone-tables).

### 1. Install the package

```bash
composer require hydrat/filament-table-layout-toggle
```

### 2. Register the plugin

```php
use Filament\Panel;
use Hydrat\TableLayoutToggle\TableLayoutTogglePlugin;

public function panel(Panel $panel): Panel
{
    return $panel
        ->plugins([
            TableLayoutTogglePlugin::make(),
        ]);
}
```

### 3. Add the trait to the page

Use it on the component that holds the table, such as a `ListRecords` or `ManageRelatedRecords` page, a relation manager or a table widget.

```php
use Filament\Resources\Pages\ListRecords;
use Hydrat\TableLayoutToggle\Concerns\HasToggleableTable;

class ListEntries extends ListRecords
{
    use HasToggleableTable;
}
```

### 4. Define both layouts

```php
use Filament\Tables\Columns\Layout\Split;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class EntriesTable
{
    public static function configure(Table $table): Table
    {
        /** @var \Hydrat\TableLayoutToggle\Concerns\HasToggleableTable $livewire */
        $livewire = $table->getLivewire();

        return $table
            ->columns(
                $livewire->isGridLayout()
                    ? static::getGridTableColumns()
                    : static::getListTableColumns()
            )
            ->contentGrid(
                fn () => $livewire->isGridLayout()
                    ? ['md' => 2, 'lg' => 3, 'xl' => 4]
                    : null
            );
    }

    // List: regular columns
    public static function getListTableColumns(): array
    {
        return [
            TextColumn::make('status')->badge(),
            TextColumn::make('customer')->searchable()->sortable(),
            TextColumn::make('owner.name')->searchable()->toggleable(),
        ];
    }

    // Grid: columns wrapped in Stack or Split
    public static function getGridTableColumns(): array
    {
        return [
            Stack::make([
                TextColumn::make('status')->badge(),

                Split::make([
                    TextColumn::make('customer')
                        ->description(__('Customer'), position: 'above')
                        ->searchable(),

                    TextColumn::make('owner.name')
                        ->description(__('Owner'), position: 'above')
                        ->searchable(),
                ]),
            ])->space(3),
        ];
    }
}
```

> [!IMPORTANT]
> Wrap **grid** columns in a layout component such as `Stack` or `Split`, and leave **list** columns unwrapped. Filament hides row actions when a grid uses unwrapped columns.

A grid has no column headers, so `description()` is a handy way to label values. See [table layouts](https://filamentphp.com/docs/5.x/tables/layout) in the Filament documentation for more options.

## Standalone tables

Outside a panel, settings come from a configuration file instead of the plugin. [Install the package](#1-install-the-package), then publish it:

```bash
php artisan vendor:publish --tag="table-layout-toggle-config"
```

Add the trait to your Livewire component, then [define both layouts](#4-define-both-layouts) in its `table()` method:

```php
use Hydrat\TableLayoutToggle\Concerns\HasToggleableTable;

class ListUsers extends Component implements HasActions, HasSchemas, HasTable
{
    use HasToggleableTable;
    use InteractsWithActions;
    use InteractsWithSchemas;
    use InteractsWithTable;
}
```

The default persister keeps the layout in local storage. For that to work outside a panel, include its view inside your component's root element:

```blade
<div>
    {{ $this->table }}

    @include('table-layout-toggle::layout-view-persister', [
        'persistEnabled' => true,
        'persistKey' => $this->layoutPersister->getKey(),
    ])
</div>
```

You don't need this with the cache persister.

## Configuration

Every option has a default, so set only what you want to change. Panels use the plugin methods; standalone tables use the keys in `config/table-layout-toggle.php`. Panels ignore the configuration file once the plugin is registered.

| Plugin method | Configuration key | Default | What it does |
| --- | --- | --- | --- |
| `setDefaultLayout()` | `default_layout` | `'list'` | Layout shown before the user makes a choice: `'list'` or `'grid'` |
| `enableAutoMobileLayout()` | `auto_mobile_layout` | off | Starts mobile visitors on the grid |
| `persistLayoutUsing()` | `persist.persister`, `persist.cache` | local storage | How the user's choice is saved |
| `shareLayoutBetweenPages()` | `persist.share_between_pages` | off | Uses one choice for all tables |
| `displayToggleAction()` | `toggle_action.enabled` | on | Shows the toggle button automatically |
| `toggleActionHook()` | `toggle_action.position` | `'tables::toolbar.search.after'` | [Render hook](https://filamentphp.com/docs/5.x/advanced/render-hooks) where the button appears |
| `listLayoutButtonIcon()` | `toggle_action.list_icon` | `'heroicon-s-list-bullet'` | Icon that switches to the list |
| `gridLayoutButtonIcon()` | `toggle_action.grid_icon` | `'heroicon-s-squares-2x2'` | Icon that switches to the grid |

For example:

```php
TableLayoutTogglePlugin::make()
    ->setDefaultLayout('grid')
    ->shareLayoutBetweenPages()
    ->enableAutoMobileLayout()
```

Mobile detection uses the browser's `User-Agent` header, and a saved choice always takes priority.

### Remembering the layout

| Persister | Where the choice is saved |
| --- | --- |
| `LocalStoragePersister` (default) | The user's browser |
| `CachePersister` | Your application cache |
| `DisabledPersister` | Nowhere |

The cache persister also accepts a store and a lifetime in minutes, which defaults to one week:

```php
use Hydrat\TableLayoutToggle\Persisters\CachePersister;

TableLayoutTogglePlugin::make()
    ->persistLayoutUsing(
        persister: CachePersister::class,
        cacheStore: 'redis',
        cacheTtl: 60 * 24 * 28, // 4 weeks
    )
```

The same settings in the configuration file:

```php
'persist' => [
    'persister' => CachePersister::class,

    'cache' => [
        'store' => 'redis',
        'time' => 60 * 24 * 28, // 4 weeks
    ],
],
```

## Customization

### Change settings for one table

Override these methods in the component that uses `HasToggleableTable`:

```php
class ListUsers extends ListRecords
{
    use HasToggleableTable;

    public function getDefaultLayoutView(): string
    {
        return 'grid';
    }

    // setCacheStore() and setExpiration() need the cache persister
    public function configurePersister(): void
    {
        $this->layoutPersister
            ->setKey('users_table_'.auth()->id())
            ->setCacheStore('redis')
            ->setExpiration(60 * 24 * 28);
    }
}
```

### Use your own toggle button

Turn off the automatic button:

```php
TableLayoutTogglePlugin::make()
    ->displayToggleAction(false)
```

Then add the provided action wherever you need it, and customize it like any Filament action:

```php
use Hydrat\TableLayoutToggle\Facades\TableLayoutToggle;

// Above the table
$table->headerActions([
    TableLayoutToggle::getToggleViewAction(compact: true),
]);

// In the page header
protected function getHeaderActions(): array
{
    return [
        TableLayoutToggle::getToggleViewAction()
            ->hiddenLabel(false)
            ->label('Toggle layout'),
    ];
}
```

### Create a persister

Extend `AbstractPersister` to save the choice somewhere else, such as on the user model:

```php
namespace App\Filament\Persisters;

use Hydrat\TableLayoutToggle\Persisters\AbstractPersister;

class UserPersister extends AbstractPersister
{
    public function setState(string $layoutState): self
    {
        auth()->user()->update(['table_layout' => $layoutState]);

        return $this;
    }

    public function getState(): ?string
    {
        return auth()->user()->table_layout;
    }
}
```

Pass the class to `persistLayoutUsing()`. Inside it, `$this->component` is the Livewire component and `$this->getKey()` is a key for the current user and table. You can also override `onComponentBoot()` and `onComponentBooted()`.

### Publish the views

```bash
php artisan vendor:publish --tag="table-layout-toggle-views"
```

## Troubleshooting

**Row actions are missing.** Your grid columns aren't wrapped in `Stack` or `Split`, or your list and grid methods are swapped. See [Define both layouts](#4-define-both-layouts).

**The column picker disappears in the grid.** This is expected: Filament can't toggle columns inside a layout component. Use `toggleable()` on list columns only.

**A standalone table forgets its layout.** Include the persister view shown in [Standalone tables](#standalone-tables).

## Contributing

Contributions are welcome. Please read the [contribution guide](.github/CONTRIBUTING.md) first, and see the [releases](https://github.com/Hydrat-Agency/filament-table-layout-toggle/releases) for recent changes.

To report a security issue, follow the [security policy](.github/SECURITY.md) instead of opening an issue.

## Credits

- [Thomas Georgel](https://github.com/tgeorgel)
- [All contributors](https://github.com/Hydrat-Agency/filament-table-layout-toggle/graphs/contributors)

The toggle was first built in [awcodes/filament-curator](https://github.com/awcodes/filament-curator). This package extracts it for use in any project and adds saved layouts.

## License

Released under the [MIT License](LICENSE.md).

<?php

namespace App\Filament\Resources\OrdenServicios\Pages;

use App\Filament\Resources\OrdenServicios\OrdenServicioResource;
use App\Models\OrdenServicio;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListOrdenServicios extends ListRecords
{
    protected static string $resource = OrdenServicioResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Recibir vehículo')->icon('heroicon-o-plus'),
        ];
    }

    public function getTabs(): array
    {
        $porFacturar = auth()->user()?->can('facturacion.ver') ? OrdenServicio::porFacturar()->count() : 0;

        return array_filter([
            'abiertas' => Tab::make('Abiertas')->modifyQueryUsing(fn (Builder $query) => $query->whereNull('cerrada_at')),
            'por_facturar' => auth()->user()?->can('facturacion.ver')
                ? Tab::make('Por facturar')->modifyQueryUsing(fn (Builder $query) => $query->porFacturar())
                    ->badge($porFacturar ?: null)->badgeColor('warning')
                : null,
            'cerradas' => Tab::make('Cerradas')->modifyQueryUsing(fn (Builder $query) => $query->whereNotNull('cerrada_at')),
            'todas' => Tab::make('Todas'),
        ]);
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return 'abiertas';
    }
}

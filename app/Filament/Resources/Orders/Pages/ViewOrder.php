<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Resources\Orders\Actions\OrderActions;
use App\Filament\Resources\Orders\OrderResource;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Contracts\Support\Htmlable;

class ViewOrder extends ViewRecord
{
    protected static string $resource = OrderResource::class;

    public function getTitle(): string|Htmlable
    {
        return 'Order '.$this->getRecord()->order_number;
    }

    public function getSubheading(): ?string
    {
        $record = $this->getRecord();

        return 'Placed '.$record->created_at->format('d M Y, g:i a').' · '.$record->source->getLabel()
            .($record->creator ? ' · by '.$record->creator->name : '');
    }

    protected function getHeaderActions(): array
    {
        return [
            ...OrderActions::statusActions(),
            OrderActions::whatsapp(),
            ActionGroup::make([
                OrderActions::addNote(),
                OrderActions::print(),
                EditAction::make()->label('Edit details'),
            ])->button()->label('More')->color('gray'),
        ];
    }
}

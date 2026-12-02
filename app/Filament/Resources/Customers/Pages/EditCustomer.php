<?php

namespace App\Filament\Resources\Customers\Pages;

use App\Filament\Resources\Customers\CustomerResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class EditCustomer extends EditRecord
{
    protected static string $resource = CustomerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('whatsapp')
                ->label('WhatsApp')
                ->icon(Heroicon::OutlinedChatBubbleLeftRight)
                ->color('success')
                ->url(fn (): string => $this->getRecord()->whatsappUrl(), shouldOpenInNewTab: true),
            DeleteAction::make()
                ->visible(fn (): bool => ! $this->getRecord()->orders()->exists()),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (! ($data['is_blocked'] ?? false)) {
            $data['blocked_reason'] = null;
        }

        return $data;
    }
}

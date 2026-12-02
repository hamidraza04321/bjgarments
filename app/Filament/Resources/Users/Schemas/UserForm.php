<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Models\User;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Details')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('name')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('email')
                            ->label('Email address')
                            ->email()
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true),
                        TextInput::make('phone')
                            ->tel()
                            ->maxLength(20),
                        TextInput::make('password')
                            ->password()
                            ->revealable()
                            ->minLength(8)
                            ->required(fn (string $operation): bool => $operation === 'create')
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->helperText(fn (string $operation): ?string => $operation === 'edit'
                                ? 'Leave empty to keep the current password.'
                                : null),
                    ]),

                Section::make('Access')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        Select::make('roles')
                            ->relationship(
                                'roles',
                                'name',
                                // Only a super admin can hand out the super admin role.
                                fn (Builder $query) => auth()->user()?->hasRole(User::SUPER_ADMIN)
                                    ? $query
                                    : $query->where('name', '!=', User::SUPER_ADMIN),
                            )
                            ->getOptionLabelFromRecordUsing(fn (Model $record): string => Str::headline($record->name))
                            ->multiple()
                            ->preload()
                            ->required()
                            ->helperText('Staff can only open the admin panel when they have a role.'),
                        Toggle::make('is_active')
                            ->label('Active')
                            ->default(true)
                            ->inline(false)
                            ->helperText('Turn off to block login without deleting the account.')
                            // Nobody can lock themselves out.
                            ->disabled(fn (?Model $record): bool => $record?->is(auth()->user()) ?? false),
                    ]),
            ]);
    }
}

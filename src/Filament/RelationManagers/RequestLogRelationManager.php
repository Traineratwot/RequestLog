<?php

namespace Traineratwot\RequestLog\Filament\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Traineratwot\RequestLog\Filament\Resources\RequestLogResource;

class RequestLogRelationManager extends RelationManager
{
    protected static string $relationship = 'requestLogs';

    public function form(Schema $schema): Schema
    {
        return RequestLogResource::form($schema);
    }

    public function table(Table $table): Table
    {
        return RequestLogResource::table($table);
    }

    public function isReadOnly(): bool
    {
        return true;
    }
}

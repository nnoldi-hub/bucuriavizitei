<?php

namespace App\Filament\Resources\CampaignResource\RelationManagers;

use App\Filament\Resources\VisitResource;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Livewire\Attributes\On;

class VisitsRelationManager extends RelationManager
{
    protected static string $relationship = 'visits';

    protected static ?string $title = 'Vizite repartizate';

    #[On('refreshVisits')]
    public function refreshVisits(): void
    {
        // re-randare după generare
    }

    public function form(Form $form): Form
    {
        return VisitResource::form($form);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['visitee', 'visitGroup.members']))
            ->columns(VisitResource::tableColumns(showCampaign: false))
            ->filters(VisitResource::tableFilters())
            ->headerActions([Tables\Actions\CreateAction::make()->label('Adaugă manual')])
            ->actions(VisitResource::rowActions())
            ->bulkActions([Tables\Actions\DeleteBulkAction::make()])
            ->defaultSort('scheduled_at');
    }
}

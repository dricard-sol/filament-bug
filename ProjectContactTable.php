<?php

namespace App\Filament\Resources\Admin\ProjectResource\Tables;

use App\Filament\Resources\Admin\Contacts\Components\ContactPicker;
use App\Filament\Resources\Admin\Contacts\ContactResource;
use App\Filament\Resources\Admin\Contacts\Schemas\ContactForm;
use Domain\Admin\Contacts\Actions\CreateContactAction;
use Domain\Admin\Contacts\Contact;
use Domain\Admin\Contacts\Enums\ContactType;
use Domain\Admin\Projects\Project;
use Filament\Actions\Action;
use Filament\Actions\AttachAction;
use Filament\Actions\DetachAction;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ProjectContactTable
{
    public function __construct(
        protected Project $project,
    ) {}

    public function configure(Table $table): Table
    {
        return $table
            ->recordActions($this->getRecordActions())
            ->columns($this->getColumns())
            ->headerActions($this->getHeaderActions())
            ->modelLabel(ContactResource::getModelLabel())
            ->paginated(false)
            ->recordTitleAttribute('name');
    }

    protected function getColumns(): array
    {
        return [
            TextColumn::make('name')
                ->label(__('admin/contact.col.name'))
                ->searchable()
                ->description(fn(Contact $record) => $record->title),

            TextColumn::make('company')
                ->label(__('admin/contact.col.company'))
                ->getStateUsing(fn(Contact $record) => $record->company->name ?? $record->client->name),

            TextColumn::make('coordinates')
                ->label(__('admin/contact.col.coordinates'))
                ->listWithLineBreaks()
                ->getStateUsing(fn(Contact $record) => [
                    $record->email,
                    $record->formatted_phone_number,
                ]),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('createContact')
                ->label(__('admin/contact.action.create.heading'))
                ->schema(fn(Schema $schema) => ContactForm::configure($schema))
                ->fillForm([
                    'type' => ContactType::Worksite->value,
                    'client_id' => $this->project->client_id,
                    'company_id' => $this->project->contractor_id,
                ])
                ->action(function (array $data, CreateContactAction $createContactAction) {
                    $contact = $createContactAction->execute($data);
                    $this->project->contacts()->syncWithoutDetaching($contact->id);
                }),
            AttachAction::make()
                ->recordSelect(fn() => ContactPicker::make('recordId')->hiddenLabel())
                ->action(fn(array $data) => $this->project->contacts()->syncWithoutDetaching($data['recordId'])),
        ];
    }

    protected function getRecordActions(): array
    {
        return [
            DetachAction::make(),
        ];
    }
}

<?php

namespace App\Filament\Resources\InvitationRequests\Pages;

use App\Filament\Resources\InvitationRequests\InvitationRequestResource;
use Filament\Resources\Pages\ManageRecords;

class ManageInvitationRequests extends ManageRecords
{
    protected static string $resource = InvitationRequestResource::class;

    // Requests come from the public form.
    protected function getHeaderActions(): array
    {
        return [];
    }
}

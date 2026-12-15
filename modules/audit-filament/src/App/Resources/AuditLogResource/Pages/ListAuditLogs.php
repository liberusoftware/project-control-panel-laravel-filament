<?php

declare(strict_types=1);

namespace Liberu\Foundation\AuditFilament\App\Resources\AuditLogResource\Pages;

use Filament\Resources\Pages\ListRecords;
use Liberu\Foundation\AuditFilament\App\Resources\AuditLogResource;

class ListAuditLogs extends ListRecords
{
    protected static string $resource = AuditLogResource::class;
}

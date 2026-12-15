<?php

declare(strict_types=1);

namespace Liberu\Foundation\AuditFilament\Resources\AuditLogResource\Pages;

use Filament\Resources\Pages\ListRecords;
use Liberu\Foundation\AuditFilament\Admin\Resources\AuditLogResource;

class ListAuditLogs extends ListRecords
{
    protected static string $resource = AuditLogResource::class;
}

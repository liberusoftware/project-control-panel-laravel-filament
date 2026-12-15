<?php

declare(strict_types=1);

namespace Liberu\Foundation\AuditFilament\Resources\AuditLogResource\Pages;

use Filament\Resources\Pages\ViewRecord;
use Liberu\Foundation\AuditFilament\Admin\Resources\AuditLogResource;

class ViewAuditLog extends ViewRecord
{
    protected static string $resource = AuditLogResource::class;
}

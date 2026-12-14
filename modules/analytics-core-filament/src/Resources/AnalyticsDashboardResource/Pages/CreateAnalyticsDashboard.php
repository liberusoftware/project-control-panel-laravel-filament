<?php

declare(strict_types=1);

namespace Liberu\Foundation\AnalyticsCoreFilament\Resources\AnalyticsDashboardResource\Pages;

use Filament\Resources\Pages\CreateRecord;
use Liberu\Foundation\AnalyticsCoreFilament\App\Resources\AnalyticsDashboardResource;

class CreateAnalyticsDashboard extends CreateRecord
{
    protected static string $resource = AnalyticsDashboardResource::class;
}

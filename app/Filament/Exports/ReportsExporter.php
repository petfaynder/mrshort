<?php

namespace App\Filament\Exports;

use App\Models\LinkClick;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;

class ReportsExporter extends Exporter
{
    protected static ?string $model = LinkClick::class;

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('id')->label('ID'),
            ExportColumn::make('link.code')->label('Short Code'),
            ExportColumn::make('country')->label('Country'),
            ExportColumn::make('device_type')->label('Device'),
            ExportColumn::make('os')->label('OS'),
            ExportColumn::make('browser')->label('Browser'),
            ExportColumn::make('cpm_rate')->label('CPM Rate'),
            ExportColumn::make('is_bot')->label('Is Bot'),
            ExportColumn::make('created_at')->label('Created At'),
        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        $body = 'Rapor dışa aktarımı tamamlandı: ' . number_format($export->successful_rows) . ' satır aktarıldı.';

        if ($failedRowsCount = $export->getFailedRowsCount()) {
            $body .= ' ' . number_format($failedRowsCount) . ' satır aktarılamadı.';
        }

        return $body;
    }
}

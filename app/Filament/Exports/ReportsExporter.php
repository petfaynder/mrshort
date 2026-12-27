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
            ExportColumn::make('link.code')->label('Kısa Kod'),
            ExportColumn::make('country')->label('Ülke'),
            ExportColumn::make('device_type')->label('Cihaz'),
            ExportColumn::make('os')->label('İşletim Sistemi'),
            ExportColumn::make('browser')->label('Tarayıcı'),
            ExportColumn::make('cpm_rate')->label('CPM Oranı'),
            ExportColumn::make('is_bot')->label('Bot mu?'),
            ExportColumn::make('created_at')->label('Tarih'),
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

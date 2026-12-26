<?php

namespace App\Filament\Resources;

use App\Filament\Resources\DmcaComplaintResource\Pages;
use App\Models\DmcaComplaint;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Builder;

class DmcaComplaintResource extends Resource
{
    protected static ?string $model = DmcaComplaint::class;

    protected static ?string $slug = 'dmca-complaints';

    protected static ?string $navigationIcon = 'heroicon-o-shield-exclamation';

    protected static ?string $navigationLabel = 'DMCA Şikayetleri';

    protected static ?string $navigationGroup = 'Destek & Topluluk';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'DMCA Şikayeti';

    protected static ?string $pluralModelLabel = 'DMCA Şikayetleri';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['link']);
    }

    public static function getNavigationBadge(): ?string
    {
        return cache()->remember('admin_nav_pending_dmca', 60, function () {
            $count = static::getModel()::where('status', 'pending')->count();
            return $count > 0 ? (string) $count : null;
        });
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Şikayet Bilgileri')
                    ->schema([
                        Forms\Components\TextInput::make('link_code')
                            ->label('Kısa Kod')
                            ->disabled(),
                        Forms\Components\Textarea::make('original_url')
                            ->label('Hedef URL')
                            ->disabled()
                            ->rows(2),
                        Forms\Components\Select::make('complaint_type')
                            ->label('Şikayet Türü')
                            ->options(DmcaComplaint::complaintTypeLabels())
                            ->disabled(),
                        Forms\Components\TextInput::make('reporter_name')
                            ->label('Bildiren Adı')
                            ->disabled(),
                        Forms\Components\TextInput::make('reporter_email')
                            ->label('Bildiren E-posta')
                            ->disabled(),
                        Forms\Components\TextInput::make('reporter_ip')
                            ->label('IP Adresi')
                            ->disabled(),
                        Forms\Components\Textarea::make('description')
                            ->label('Açıklama')
                            ->disabled()
                            ->rows(4)
                            ->columnSpanFull(),
                    ])->columns(2),

                Forms\Components\Section::make('Yönetim Kararı')
                    ->schema([
                        Forms\Components\Select::make('status')
                            ->label('Durum')
                            ->options(DmcaComplaint::statusLabels())
                            ->required(),
                        Forms\Components\Textarea::make('admin_notes')
                            ->label('Yönetici Notları')
                            ->rows(3)
                            ->helperText('Bu alan yalnızca yöneticiler tarafından görülebilir.'),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label('ID')
                    ->sortable(),
                Tables\Columns\TextColumn::make('link_code')
                    ->label('Kısa Link')
                    ->searchable()
                    ->badge()
                    ->url(fn (DmcaComplaint $record): string => $record->link_id
                        ? LinkResource::getUrl('edit', ['record' => $record->link_id])
                        : LinkResource::getUrl('index', ['tableSearch' => $record->link_code]))
                    ->color('primary'),
                Tables\Columns\IconColumn::make('link.is_blocked')
                    ->label('Engelli Mi?')
                    ->boolean(),
                Tables\Columns\TextColumn::make('complaint_type')
                    ->label('Tür')
                    ->formatStateUsing(fn (string $state): string => DmcaComplaint::complaintTypeLabels()[$state] ?? $state)
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'copyright' => 'warning',
                        'malware', 'illegal', 'phishing', 'sexual_content' => 'danger',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('reporter_name')
                    ->label('Bildiren')
                    ->searchable(),
                Tables\Columns\TextColumn::make('reporter_email')
                    ->label('E-posta')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('status')
                    ->label('Durum')
                    ->formatStateUsing(fn (string $state): string => DmcaComplaint::statusLabels()[$state] ?? $state)
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'pending' => 'warning',
                        'reviewing' => 'info',
                        'resolved' => 'success',
                        'rejected' => 'gray',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Tarih')
                    ->dateTime('d.m.Y H:i')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Durum')
                    ->options(DmcaComplaint::statusLabels()),
                Tables\Filters\SelectFilter::make('complaint_type')
                    ->label('Şikayet Türü')
                    ->options(DmcaComplaint::complaintTypeLabels()),
            ])
            ->actions([
                Tables\Actions\ViewAction::make()->label('İncele'),
                Tables\Actions\EditAction::make()->label('Düzenle'),
                Tables\Actions\Action::make('block_link')
                    ->label('Linki Engelle')
                    ->icon('heroicon-o-no-symbol')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalHeading('Linki Engelle')
                    ->modalDescription('Bu link engellenecek ve artık hedef adrese yönlendirme yapmayacaktır. Onaylıyor musunuz?')
                    ->visible(fn (DmcaComplaint $record): bool => $record->link && !$record->link->is_blocked)
                    ->action(function (DmcaComplaint $record) {
                        if ($record->link) {
                            $record->link->update(['is_blocked' => true]);
                            $record->update([
                                'status' => 'resolved',
                                'resolved_at' => now(),
                                'admin_notes' => ($record->admin_notes ? $record->admin_notes . "\n" : '') . '[' . now()->format('d.m.Y H:i') . '] Link engellendi.',
                            ]);
                            cache()->forget('admin_nav_pending_dmca');
                            Notification::make()->title('Link başarıyla engellendi')->success()->send();
                        }
                    }),
                Tables\Actions\Action::make('unblock_link')
                    ->label('Engeli Kaldır')
                    ->icon('heroicon-o-lock-open')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (DmcaComplaint $record): bool => (bool) ($record->link && $record->link->is_blocked))
                    ->action(function (DmcaComplaint $record) {
                        if ($record->link) {
                            $record->link->update(['is_blocked' => false]);
                            $record->update([
                                'admin_notes' => ($record->admin_notes ? $record->admin_notes . "\n" : '') . '[' . now()->format('d.m.Y H:i') . '] Link engeli kaldırıldı.',
                            ]);
                            cache()->forget('admin_nav_pending_dmca');
                            Notification::make()->title('Link engeli kaldırıldı')->success()->send();
                        }
                    }),
                Tables\Actions\Action::make('delete_link')
                    ->label('Linki Sil')
                    ->icon('heroicon-o-trash')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('Linki Kalıcı Olarak Sil')
                    ->modalDescription('Bu link kalıcı olarak silinecektir. Onaylıyor musunuz?')
                    ->visible(fn (DmcaComplaint $record): bool => $record->link !== null)
                    ->action(function (DmcaComplaint $record) {
                        if ($record->link) {
                            $record->link->delete();
                            $record->update([
                                'status' => 'resolved',
                                'resolved_at' => now(),
                                'link_id' => null,
                                'admin_notes' => ($record->admin_notes ? $record->admin_notes . "\n" : '') . '[' . now()->format('d.m.Y H:i') . '] Link silindi.',
                            ]);
                            cache()->forget('admin_nav_pending_dmca');
                            Notification::make()->title('Link kalıcı olarak silindi')->success()->send();
                        }
                    }),
                Tables\Actions\Action::make('reject')
                    ->label('Reddet')
                    ->icon('heroicon-o-x-circle')
                    ->color('gray')
                    ->requiresConfirmation()
                    ->visible(fn (DmcaComplaint $record): bool => $record->status !== 'rejected')
                    ->action(function (DmcaComplaint $record) {
                        $record->update([
                            'status' => 'rejected',
                            'resolved_at' => now(),
                            'admin_notes' => ($record->admin_notes ? $record->admin_notes . "\n" : '') . '[' . now()->format('d.m.Y H:i') . '] Şikayet reddedildi.',
                        ]);
                        cache()->forget('admin_nav_pending_dmca');
                        Notification::make()->title('Şikayet reddedildi')->success()->send();
                    }),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\BulkAction::make('mark_resolved')
                        ->label('Engelle & Çözüldü İşaretle')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->requiresConfirmation()
                        ->action(function ($records) {
                            $records->each(function (DmcaComplaint $record) {
                                $record->link?->update(['is_blocked' => true]);
                                $record->update([
                                    'status' => 'resolved',
                                    'resolved_at' => now(),
                                ]);
                            });
                            cache()->forget('admin_nav_pending_dmca');
                        }),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListDmcaComplaints::route('/'),
            'view' => Pages\ViewDmcaComplaint::route('/{record}'),
            'edit' => Pages\EditDmcaComplaint::route('/{record}/edit'),
        ];
    }
}

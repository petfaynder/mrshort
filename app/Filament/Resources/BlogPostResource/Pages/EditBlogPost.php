<?php

namespace App\Filament\Resources\BlogPostResource\Pages;

use App\Filament\Resources\BlogPostResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditBlogPost extends EditRecord
{
    protected static string $resource = BlogPostResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $content = (string) ($data['content'] ?? '');
        $isRich = BlogPostResource::hasRichHtmlContent($content);

        $data['editor_mode'] = $isRich ? 'html' : 'visual';
        $data['content_visual'] = $isRich ? '' : $content;
        $data['uploaded_featured_image'] = null;

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data = BlogPostResource::normalizeFormPayload($data);

        if (!empty($data['is_published']) && empty($data['published_at']) && empty($this->record->published_at)) {
            $data['published_at'] = now();
        }

        return $data;
    }

    protected function afterSave(): void
    {
        BlogPostResource::bustSeoCaches();
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make()
                ->label('Sil')
                ->after(fn () => BlogPostResource::bustSeoCaches()),
        ];
    }
}

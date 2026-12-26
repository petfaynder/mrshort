@if($record)
<div class="p-6 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900/60 max-h-[500px] overflow-y-auto space-y-4">
    {{-- Initial Message --}}
    @include('filament.components.ticket-message', [
        'message' => $record->message,
        'user' => $record->user,
        'timestamp' => $record->created_at,
        'is_admin' => false,
    ])

    {{-- Replies --}}
    @foreach($record->replies as $reply)
        @include('filament.components.ticket-message', [
            'message' => $reply->message,
            'user' => $reply->user,
            'timestamp' => $reply->created_at,
            'is_admin' => $reply->user?->is_admin ?? false,
        ])
    @endforeach

    @if($record->replies->isEmpty())
        <div class="text-center py-6 text-gray-500 dark:text-gray-400">
            <p class="text-sm">Henüz yanıt gönderilmemiş.</p>
        </div>
    @endif
</div>
@endif

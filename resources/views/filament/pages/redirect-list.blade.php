<x-filament-panels::page class="fi-resource-list-records-page">
    <div class="flex flex-col gap-y-6">
        <x-filament::section>
            <x-slot name="heading">Automatic redirects by content item</x-slot>
            <x-slot name="description">
                Choose which items redirect their old URLs after a slug change. This setting applies to every language for the item and affects future changes only.
                @if (! $this->automaticRedirectEnabled())
                    Enable automatic redirects in SEO settings to use them.
                @endif
            </x-slot>
            <div class="grid gap-3 sm:grid-cols-2">
                <label class="text-sm">Content type
                    <select wire:model.live="contentType" class="mt-1 block w-full rounded-lg border-gray-300 text-sm dark:bg-gray-900 dark:border-gray-700">
                        @foreach (\App\Services\Redirects\SlugRedirector::CONTENT_TYPES as $key => [$label])
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="text-sm">Search by title
                    <input wire:model.live.debounce.400ms="contentSearch" type="search" class="mt-1 block w-full rounded-lg border-gray-300 text-sm dark:bg-gray-900 dark:border-gray-700" />
                </label>
            </div>
            @php($records = $this->contentRecords())
            <div class="mt-4 divide-y divide-gray-200 dark:divide-gray-700">
                @forelse ($records as $record)
                    <div wire:key="redirect-record-{{ $contentType }}-{{ $record->getKey() }}" class="flex items-center justify-between gap-3 py-3">
                        <span class="text-sm font-medium">{{ $this->contentRecordLabel($record) }}</span>
                        @php($enabled = $this->contentRedirectEnabled($record->getKey()))
                        <x-filament::button size="sm" :color="$enabled ? 'success' : 'gray'"
                            wire:click="toggleContentRedirect('{{ $contentType }}', {{ $record->getKey() }})"
                            wire:loading.attr="disabled"
                            :aria-label="($enabled ? 'Disable automatic redirects for ' : 'Enable automatic redirects for ') . $this->contentRecordLabel($record)"
                            :disabled="! (auth()->user()?->isAdmin() ?? false)">
                            {{ $enabled ? 'Enabled' : 'Disabled' }}
                        </x-filament::button>
                    </div>
                @empty
                    <p class="py-4 text-sm text-gray-500">No items found.</p>
                @endforelse
            </div>
            @if ($records->lastPage() > 1)
                <div class="mt-4 flex items-center justify-between gap-3 text-sm">
                    <x-filament::button size="sm" color="gray" wire:click="$set('contentPage', {{ max(1, $contentPage - 1) }})" :disabled="$contentPage <= 1">Previous</x-filament::button>
                    <span>Page {{ $records->currentPage() }} of {{ $records->lastPage() }}</span>
                    <x-filament::button size="sm" color="gray" wire:click="$set('contentPage', {{ min($records->lastPage(), $contentPage + 1) }})" :disabled="$contentPage >= $records->lastPage()">Next</x-filament::button>
                </div>
            @endif
        </x-filament::section>

        <x-filament-panels::resources.tabs />
        {{ \Filament\Support\Facades\FilamentView::renderHook(\Filament\View\PanelsRenderHook::RESOURCE_PAGES_LIST_RECORDS_TABLE_BEFORE, scopes: $this->getRenderHookScopes()) }}
        {{ $this->table }}
        {{ \Filament\Support\Facades\FilamentView::renderHook(\Filament\View\PanelsRenderHook::RESOURCE_PAGES_LIST_RECORDS_TABLE_AFTER, scopes: $this->getRenderHookScopes()) }}
    </div>
</x-filament-panels::page>

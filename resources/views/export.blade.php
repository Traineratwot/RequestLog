<div x-data="{ copied: false }" class="space-y-4">
    <div class="flex justify-end">
        <x-filament::button
            type="button"
            color="gray"
            size="sm"
            x-on:click="navigator.clipboard.writeText({{ \Illuminate\Support\Js::from($content) }}); copied = true; setTimeout(() => copied = false, 2000)"
        >
            <span x-show="! copied">{{ __('request-log::request-log.copy') }}</span>
            <span x-show="copied" x-cloak>{{ __('request-log::request-log.copied') }}</span>
        </x-filament::button>
    </div>

    <pre class="rounded-lg bg-gray-950 p-4 text-sm text-gray-100" style="max-height: 65vh; overflow: auto; white-space: pre-wrap; word-break: break-word;"><code>{{ $content }}</code></pre>
</div>

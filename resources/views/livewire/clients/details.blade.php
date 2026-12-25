<dl class="divide-y divide-line border-y border-line">
    @foreach ($details as $label => $value)
        <div class="grid grid-cols-[6.5rem_minmax(0,1fr)] gap-3 py-3">
            <dt class="text-ink-soft">{{ $label }}</dt>
            <dd class="font-medium wrap-anywhere">{{ $value }}</dd>
        </div>
    @endforeach
</dl>

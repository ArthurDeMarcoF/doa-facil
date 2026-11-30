@props([
    'head' => null,
])

<div {{ $attributes->merge(['class' => 'table-wrapper']) }}>
    <table class="data-table">
        @if ($head)
            <thead>
                {{ $head }}
            </thead>
        @endif
        <tbody>
            {{ $slot }}
        </tbody>
    </table>
</div>

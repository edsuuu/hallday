@props(['label', 'hint' => 'Exemplo: 1.234,56'])

<x-forms.input
    :label="$label.' (R$)'"
    type="text"
    inputmode="decimal"
    autocomplete="off"
    :placeholder="$hint"
    {{ $attributes->class('tabular-nums') }}
/>

@props([
    'name',
    'message' => null,
    'expression' => null,
    'text' => null,
])

@php
    $errorId = str($name)->slug('-').'-error';
    $serverMessage = $message ?? $errors->first($name);
    $alpineCondition = $expression ? '('.$expression.')'.($serverMessage ? ' || true' : '') : null;
    $alpineText = $text ?? ($serverMessage ? \Illuminate\Support\Js::from($serverMessage) : 'true');
@endphp

<div class="min-h-5" aria-live="polite">
    @if ($expression)
        <p id="{{ $errorId }}" data-form-error class="mt-1 text-[13px] leading-5 text-red-600 dark:text-red-400" x-show="{!! $alpineCondition !!}" x-cloak x-text="{!! $alpineText !!}">{{ $serverMessage }}</p>
    @elseif ($serverMessage)
        @error($name)
            <p id="{{ $errorId }}" data-form-error class="mt-1 text-[13px] leading-5 text-red-600 dark:text-red-400">{{ $message }}</p>
        @else
            <p id="{{ $errorId }}" data-form-error class="mt-1 text-[13px] leading-5 text-red-600 dark:text-red-400">{{ $serverMessage }}</p>
        @enderror
    @else
        <p id="{{ $errorId }}" data-form-error class="mt-1 text-[13px] leading-5 text-red-600 dark:text-red-400"></p>
    @endif
</div>

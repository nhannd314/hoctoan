@props(['name', 'label', 'error' => null, 'invalid' => 'false', 'type' => 'text', 'hint' => null])

@php
    $isPassword = $type === 'password';
    $hasError = "Boolean({$invalid} || serverErrors.{$name})";
@endphp

{{--
    "name" is also the Alpine property holding the value; "invalid" is an Alpine expression from the surrounding form.
    The form also provides "serverErrors", which it empties as soon as something is edited.
--}}
<div class="flex flex-col gap-2">
    <label for="{{ $name }}" class="htp-text-label">{{ $label }}</label>

    <div class="relative" @if ($isPassword) x-data="{ isVisible: false }" @endif>
        <input
            id="{{ $name }}"
            name="{{ $name }}"
            type="{{ $type }}"
            @if ($isPassword) :type="isVisible ? 'text' : 'password'" @endif
            x-model="{{ $name }}"
            :aria-invalid="{{ $hasError }}"
            aria-describedby="{{ $name }}-note"
            {{ $attributes->class([
                'h-14 w-full rounded-md border-2 border-border-strong bg-surface pl-4 text-body text-ink',
                'focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-primary',
                'aria-invalid:border-danger aria-invalid:bg-danger-bg',
                $isPassword ? 'pr-21' : 'pr-4',
            ]) }}
        >

        @if ($isPassword)
            <button
                type="button"
                class="absolute top-1.5 right-1.5 h-11 cursor-pointer rounded-sm px-3 text-[16px]/6 font-semibold text-primary-text focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-primary"
                aria-label="Hiện mật khẩu"
                :aria-label="isVisible ? 'Ẩn mật khẩu' : 'Hiện mật khẩu'"
                x-text="isVisible ? 'Ẩn' : 'Hiện'"
                @click="isVisible = ! isVisible"
            >Hiện</button>
        @endif
    </div>

    <div id="{{ $name }}-note" class="contents">
        @if ($hint)
            <p class="htp-text-caption text-ink-muted" x-show="! ({{ $hasError }})">{{ $hint }}</p>
        @endif

        <x-field-error :when="$invalid">{{ $error }}</x-field-error>
        @error($name)
            <x-field-error when="serverErrors.{{ $name }}">{{ $message }}</x-field-error>
        @enderror
    </div>
</div>

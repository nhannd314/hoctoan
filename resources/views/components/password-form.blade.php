@php
    $isOpen = $errors->hasAny(['current_password', 'password']);
@endphp

<section id="doi-mat-khau" {{ $attributes->class('flex flex-col gap-5') }} x-data="{ isOpen: @js($isOpen) }">
    <h2>
        <button
            type="button"
            class="htp-text-heading-3 flex min-h-13 w-full cursor-pointer items-center justify-between gap-4 rounded-md text-left hover:text-primary-text focus-visible:outline-3 focus-visible:outline-offset-3 focus-visible:outline-primary"
            aria-expanded="{{ $isOpen ? 'true' : 'false' }}"
            aria-controls="form-doi-mat-khau"
            :aria-expanded="isOpen"
            @click="isOpen = ! isOpen; if (isOpen) $nextTick(() => document.getElementById('current_password').focus())"
        >
            Đổi mật khẩu
            <x-line-icon name="chevron-down" ::class="isOpen && 'rotate-180'" />
        </button>
    </h2>

    @if (session('isPasswordChanged'))
        <x-alert tone="success" title="Đã đổi mật khẩu">Các máy khác cần đăng nhập lại bằng mật khẩu mới.</x-alert>
    @endif

    <form
        id="form-doi-mat-khau"
        x-show="isOpen"
        @if (! $isOpen) x-cloak @endif
        method="post"
        action="{{ route('profile.password.update') }}"
        novalidate
        class="flex flex-col gap-5"
        x-data="{
            current_password: '',
            password: '',
            isSubmitted: false,
            serverErrors: @js($errors->getMessages()),
            get isCurrentPasswordInvalid() { return this.isSubmitted && ! this.current_password },
            get isPasswordInvalid() { return this.isSubmitted && this.password.length < 8 },
        }"
        @input="isSubmitted = false; serverErrors = {}"
        x-init="$nextTick(() => $root.querySelector('[aria-invalid]')?.focus())"
        @submit="
            isSubmitted = true;
            if (isCurrentPasswordInvalid || isPasswordInvalid) {
                $event.preventDefault();
                $nextTick(() => $root.querySelector('[aria-invalid]')?.focus());
            }
        "
    >
        @csrf
        @method('put')
        {{-- Tells password managers which account the new password belongs to. --}}
        <input type="text" name="username" value="{{ auth()->user()->email ?? auth()->user()->phone }}" autocomplete="username" readonly hidden>

        <x-text-field
            name="current_password"
            type="password"
            label="Mật khẩu hiện tại"
            error="Em nhập mật khẩu hiện tại nhé"
            invalid="isCurrentPasswordInvalid"
            autocomplete="current-password"
        />

        <x-text-field
            name="password"
            type="password"
            label="Mật khẩu mới"
            hint="Ít nhất 8 ký tự"
            error="Mật khẩu cần ít nhất 8 ký tự"
            invalid="isPasswordInvalid"
            autocomplete="new-password"
        />

        <x-button type="submit" outline class="w-full">Đổi mật khẩu</x-button>
    </form>
</section>

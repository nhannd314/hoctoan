<x-auth-layout title="Đăng nhập" subtitle="Chào em, mình học tiếp nhé!">
    <x-slot:illustration>
        <x-rubik-solved />
    </x-slot:illustration>

    <form
        method="post"
        action="{{ route('login.store') }}"
        novalidate
        class="flex flex-col gap-4"
        x-data="{
            login: @js(old('login') ?? ''),
            password: '',
            isSubmitted: false,
            serverErrors: @js($errors->getMessages()),
            get isLoginInvalid() { return this.isSubmitted && ! this.login.trim() },
            get isPasswordInvalid() { return this.isSubmitted && ! this.password },
            get isReady() { return this.isSubmitted && ! this.isLoginInvalid && ! this.isPasswordInvalid },
        }"
        @input="isSubmitted = false; serverErrors = {}"
        x-init="$nextTick(() => $root.querySelector('[aria-invalid]')?.focus())"
        @submit="
            isSubmitted = true;
            if (! isReady) {
                $event.preventDefault();
                $nextTick(() => $root.querySelector('[aria-invalid]')?.focus());
            }
        "
    >
        @csrf

        <x-text-field
            name="login"
            label="Email hoặc số điện thoại của bố hoặc mẹ"
            error="Em nhập email hoặc số điện thoại nhé"
            invalid="isLoginInvalid"
            autocomplete="username"
            autocapitalize="none"
        />

        <x-text-field
            name="password"
            type="password"
            label="Mật khẩu"
            error="Em nhập mật khẩu nhé"
            invalid="isPasswordInvalid"
            autocomplete="current-password"
        />

        <div class="flex flex-wrap items-center justify-between gap-x-4">
            <label class="inline-flex min-h-11 cursor-pointer items-center gap-2">
                <input type="checkbox" name="remember" value="1" @checked(old('remember')) class="size-6 accent-primary">
                Nhớ em trên máy này
            </label>
        </div>

        <x-button type="submit" class="w-full">Đăng nhập</x-button>
    </form>

    <p class="text-center">
        Quên mật khẩu?
        <x-text-link href="https://zalo.me/0965991099" target="_blank" rel="noopener" class="inline-flex min-h-11 items-center font-semibold">Nhắn Zalo 0965991099</x-text-link>
    </p>

    <p class="text-center">
        Em chưa có tài khoản?
        <x-text-link :href="route('register')" class="inline-flex min-h-11 items-center font-semibold">Đăng ký</x-text-link>
    </p>
</x-auth-layout>

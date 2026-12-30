@use('App\Enums\Grade')

<x-auth-layout title="Đăng ký" subtitle="Em nhờ bố mẹ điền cùng nhé.">
    <x-slot:illustration>
        <x-rubik-turning />
    </x-slot:illustration>

    <form
        method="post"
        action="{{ route('register.store') }}"
        novalidate
        class="flex flex-col gap-4"
        x-data="{
            name: @js(old('name') ?? ''),
            grade: @js((string) old('grade', Grade::Three->value)),
            email: @js(old('email') ?? ''),
            phone: @js(old('phone') ?? ''),
            password: '',
            hasConsent: @js((bool) old('consent')),
            isSubmitted: false,
            serverErrors: @js($errors->getMessages()),
            get isNameInvalid() { return this.isSubmitted && ! this.name.trim() },
            get isGradeInvalid() { return this.isSubmitted && ! /^[1-5]$/.test(this.grade) },
            get isEmailInvalid() { return this.isSubmitted && this.email.trim() !== '' && ! /^\S+@\S+\.\S+$/.test(this.email.trim()) },
            get isPhoneInvalid() { return this.isSubmitted && ! /^\+?[0-9][0-9 .()-]{7,}$/.test(this.phone.trim()) },
            get isPasswordInvalid() { return this.isSubmitted && this.password.length < 8 },
            get isConsentInvalid() { return this.isSubmitted && ! this.hasConsent },
            get isReady() {
                return this.isSubmitted && ! this.isNameInvalid && ! this.isGradeInvalid && ! this.isEmailInvalid && ! this.isPhoneInvalid && ! this.isPasswordInvalid && ! this.isConsentInvalid
            },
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
            name="name"
            label="Tên của em"
            error="Em điền tên của mình nhé"
            invalid="isNameInvalid"
            autocomplete="off"
        />

        <x-text-field
            name="grade"
            type="number"
            label="Em học lớp mấy?"
            hint="Từ lớp 1 đến lớp 5"
            error="Em nhập lớp từ 1 đến 5 nhé"
            invalid="isGradeInvalid"
            min="1"
            max="5"
            inputmode="numeric"
            autocomplete="off"
        />

        <x-text-field
            name="email"
            type="email"
            label="Email của bố hoặc mẹ"
            hint="Không bắt buộc"
            error="Email cần có dạng ten@vidu.com"
            invalid="isEmailInvalid"
            autocomplete="email"
        />

        <x-text-field
            name="phone"
            type="tel"
            label="Số điện thoại của bố hoặc mẹ"
            error="Số điện thoại chưa đúng, em xem lại nhé"
            invalid="isPhoneInvalid"
            autocomplete="tel"
        />

        <x-text-field
            name="password"
            type="password"
            label="Mật khẩu"
            hint="Ít nhất 8 ký tự"
            error="Mật khẩu cần ít nhất 8 ký tự"
            invalid="isPasswordInvalid"
            autocomplete="new-password"
        />

        <div class="flex flex-col gap-2">
            <label class="flex cursor-pointer items-start gap-3">
                <input
                    type="checkbox"
                    name="consent"
                    value="1"
                    x-model="hasConsent"
                    :aria-invalid="isConsentInvalid"
                    aria-describedby="consent-note"
                    class="mt-[3px] size-6 shrink-0 accent-primary"
                >
                <span>Tôi là phụ huynh và đồng ý với <x-text-link href="#">Chính sách bảo mật</x-text-link></span>
            </label>
            <x-field-error when="isConsentInvalid" id="consent-note">Cần bố hoặc mẹ đánh dấu ô này</x-field-error>
        </div>

        <x-button type="submit" class="w-full">Tạo tài khoản</x-button>
    </form>

    <p class="text-center">
        Em đã có tài khoản?
        <x-text-link :href="route('login')" class="inline-flex min-h-11 items-center font-semibold">Đăng nhập</x-text-link>
    </p>
</x-auth-layout>

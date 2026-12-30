@php
    $settings = [
        'values' => [
            'name' => old('name', $user->name) ?? '',
            'grade' => (string) old('grade', $user->grade?->value),
            'parent_name' => old('parent_name', $user->parent_name) ?? '',
            'email' => old('email', $user->email) ?? '',
            'phone' => old('phone', $user->phone) ?? '',
        ],
        'isGradeRequired' => $user->grade !== null,
        'avatarUrl' => $user->avatar ? Storage::disk('public')->url($user->avatar) : null,
        'serverErrors' => (object) $errors->getMessages(),
    ];
@endphp

<x-layout title="Hồ sơ của em" class="px-[clamp(16px,4vw,40px)] py-12">
    <div class="mx-auto flex w-full max-w-[640px] flex-col gap-6 rounded-lg border-2 border-border bg-surface p-[clamp(20px,5vw,40px)]">
        <h1 class="htp-text-heading-1">Hồ sơ của em</h1>

        @if (session('isSaved'))
            <x-alert tone="success" title="Đã lưu hồ sơ" />
        @endif

        <form
            method="post"
            action="{{ route('profile.update') }}"
            enctype="multipart/form-data"
            novalidate
            class="flex flex-col gap-5"
            x-data="profile(@js($settings))"
            @input="edited"
            @submit="submit"
        >
            @csrf
            @method('put')

            <div class="flex flex-col gap-2">
                <div class="flex flex-wrap items-center gap-4">
                    <template x-if="avatarUrl">
                        <img :src="avatarUrl" alt="Ảnh đại diện của em" class="size-24 shrink-0 rounded-full object-cover">
                    </template>
                    <template x-if="! avatarUrl">
                        <x-avatar :user="$user->replicate(['avatar'])" class="size-24" />
                    </template>

                    <div class="flex flex-wrap gap-3">
                        <label class="htp-btn htp-is-primary htp-btn--outline relative cursor-pointer has-focus-visible:outline-3 has-focus-visible:outline-offset-3 has-focus-visible:outline-primary">
                            <input
                                type="file"
                                name="avatar"
                                x-ref="avatar"
                                accept="image/jpeg,image/png,image/webp"
                                aria-label="Chọn ảnh đại diện"
                                aria-describedby="avatar-note"
                                class="absolute inset-0 size-full cursor-pointer opacity-0"
                                @change="chooseAvatar"
                            >
                            Chọn ảnh
                        </label>
                        <x-button outline x-show="avatarUrl" x-cloak @click="removeAvatar">Bỏ ảnh</x-button>
                    </div>
                </div>
                <input type="hidden" name="remove_avatar" :value="isAvatarRemoved ? 1 : 0">
                <div id="avatar-note" class="contents">
                    <x-field-error when="isAvatarUnreadable">Không mở được ảnh này. Em chọn ảnh khác nhé</x-field-error>
                    @error('avatar')
                        <x-field-error when="serverErrors.avatar">{{ $message }}</x-field-error>
                    @enderror
                </div>
            </div>

            <x-text-field name="name" label="Tên của em" error="Em điền tên của mình nhé" invalid="isNameInvalid" autocomplete="off" />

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

            <x-text-field name="parent_name" label="Tên bố hoặc mẹ" hint="Không bắt buộc" autocomplete="off" />

            <x-text-field
                name="phone"
                type="tel"
                label="Số điện thoại của bố hoặc mẹ"
                error="Số điện thoại chưa đúng, em xem lại nhé"
                invalid="isPhoneInvalid"
                autocomplete="tel"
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

            <x-button type="submit" class="w-full" x-bind:disabled="isPreparingAvatar">Lưu hồ sơ</x-button>
        </form>

        <x-password-form class="border-t-2 border-border pt-6" />
    </div>
</x-layout>

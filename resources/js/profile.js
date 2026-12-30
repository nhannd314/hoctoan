const AVATAR_SIZE = 512;

/**
 * Crops a photo to a small square, so that large phone photos can be uploaded. This also drops the location that
 * phones store inside photos.
 */
async function cropToAvatar(file) {
    const photo = await createImageBitmap(file);
    const side = Math.min(photo.width, photo.height);
    const canvas = document.createElement('canvas');
    canvas.width = canvas.height = AVATAR_SIZE;

    const drawing = canvas.getContext('2d');
    drawing.fillStyle = '#fff';
    drawing.fillRect(0, 0, AVATAR_SIZE, AVATAR_SIZE);
    drawing.drawImage(photo, (photo.width - side) / 2, (photo.height - side) / 2, side, side, 0, 0, AVATAR_SIZE, AVATAR_SIZE);

    const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', 0.85));

    return new File([blob], 'avatar.jpg', { type: 'image/jpeg' });
}

/**
 * The form for editing the student's profile. "values" holds the text fields by name.
 */
export default ({ values, isGradeRequired, avatarUrl, serverErrors }) => ({
    ...values,
    avatarUrl,
    serverErrors,
    isAvatarRemoved: false,
    isAvatarUnreadable: false,
    isPreparingAvatar: false,
    isSubmitted: false,

    init() {
        this.$nextTick(() => this.focusFirstError());
    },

    get isNameInvalid() {
        return this.isSubmitted && ! this.name.trim();
    },

    get isGradeInvalid() {
        return this.isSubmitted && ! /^[1-5]$/.test(this.grade) && (isGradeRequired || this.grade !== '');
    },

    get isEmailInvalid() {
        return this.isSubmitted && this.email.trim() !== '' && ! /^\S+@\S+\.\S+$/.test(this.email.trim());
    },

    get isPhoneInvalid() {
        return this.isSubmitted && ! /^\+?[0-9][0-9 .()-]{7,}$/.test(this.phone.trim());
    },

    edited() {
        this.isSubmitted = false;
        this.serverErrors = {};
    },

    async chooseAvatar(event) {
        const input = event.target;

        if (! input.files.length) {
            this.avatarUrl = this.isAvatarRemoved ? null : avatarUrl;

            return;
        }

        this.isPreparingAvatar = true;
        this.isAvatarUnreadable = false;

        try {
            const files = new DataTransfer();
            files.items.add(await cropToAvatar(input.files[0]));
            input.files = files.files;
            this.avatarUrl = URL.createObjectURL(input.files[0]);
        } catch {
            input.value = '';
            this.avatarUrl = this.isAvatarRemoved ? null : avatarUrl;
            this.isAvatarUnreadable = true;
        }

        this.isPreparingAvatar = false;
    },

    removeAvatar() {
        this.$refs.avatar.value = '';
        this.avatarUrl = null;
        this.isAvatarRemoved = true;
        this.isAvatarUnreadable = false;
        this.$refs.avatar.focus();
    },

    submit(event) {
        this.isSubmitted = true;

        if (this.isNameInvalid || this.isGradeInvalid || this.isEmailInvalid || this.isPhoneInvalid || this.isPreparingAvatar) {
            event.preventDefault();
            this.$nextTick(() => this.focusFirstError());
        }
    },

    focusFirstError() {
        this.$root.querySelector('[aria-invalid]')?.focus();
    },
});

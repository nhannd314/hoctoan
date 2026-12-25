<?php

test('button renders as a link only when it has an address', function () {
    $this->blade('<x-button href="/bai-hoc">Bắt đầu học</x-button>')
        ->assertSee('<a href="/bai-hoc"', false);
    $this->blade('<x-button type="submit" tone="success" disabled>Kiểm tra</x-button>')
        ->assertSee('<button type="submit"', false)
        ->assertSee('htp-is-success')
        ->assertSee('disabled="disabled"', false);
});

test('graded answer option is locked and explains its result in words', function (string $state, string $text) {
    $this->blade('<x-answer-option name="q" value="56" letter="A" :state="$state">56</x-answer-option>', ['state' => $state])
        ->assertSee($text)
        ->assertSee(' disabled', false);
})->with([['correct', 'Đúng'], ['wrong', 'Chưa đúng']]);

test('ungraded answer option can be chosen', function () {
    $this->blade('<x-answer-option name="q" value="56" letter="A" checked>56</x-answer-option>')
        ->assertSee(' checked', false)
        ->assertDontSee(' disabled', false)
        ->assertDontSee('Đúng');
});

test('answer input gives gentle feedback when the answer is wrong', function () {
    $this->blade('<x-answer-input expression="36 : 4" name="answer" value="8" state="wrong" />')
        ->assertSee('Kết quả của 36 : 4')
        ->assertSee('aria-invalid="true"', false)
        ->assertSee('Em tính lại nhé');
});

test('progress shows the count and turns to success when complete', function (int $value, int $max, string $count, string $width, string $tone) {
    $this->blade('<x-progress label="Bảng nhân 7" :value="$value" :max="$max" />', ['value' => $value, 'max' => $max])
        ->assertSee($count)
        ->assertSee("width: {$width}%")
        ->assertSee($tone);
})->with([
    'in progress' => [6, 10, '6/10 câu', '60', 'htp-is-primary'],
    'complete' => [10, 10, '10/10 câu', '100', 'htp-is-success'],
    'over the maximum' => [12, 10, '10/10 câu', '100', 'htp-is-success'],
    'no questions' => [0, 0, '0/0 câu', '0', 'htp-is-primary'],
]);

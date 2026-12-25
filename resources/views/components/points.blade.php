@props(['value'])

{{-- Points in Vietnamese notation: no needless zeros, decimal comma, a space between thousands. --}}
{{ rtrim(rtrim(number_format($value, 2, ',', "\u{00A0}"), '0'), ',') }}
<?php

namespace App\Filament\Resources\Lessons\Imports;

use enshrined\svgSanitize\Sanitizer;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * A picture in an import is kept as one string until the questions are saved: either sanitized SVG code or a link.
 */
class QuestionImage
{
    /**
     * Clean SVG code and give it what a browser needs to show it in an img tag.
     */
    public static function fromSvg(string $code): string
    {
        $sanitizer = new Sanitizer;
        $sanitizer->removeRemoteReferences(true);
        $sanitizer->removeXMLTag(true);

        // Without the namespace a browser does not draw an SVG file at all, and it is often left out.
        if (! str_contains($code, 'xmlns=')) {
            $code = preg_replace('/<svg\b/', '<svg xmlns="http://www.w3.org/2000/svg"', $code, 1);
        }

        $clean = $sanitizer->sanitize($code);
        $document = $clean ? simplexml_load_string($clean, options: LIBXML_NOERROR | LIBXML_NOWARNING) : false;

        if ($document === false || $document->getName() !== 'svg') {
            throw new InvalidArgumentException('mã SVG không hợp lệ');
        }

        if (isset($document['width'], $document['height'])) {
            return trim($clean);
        }

        $viewBox = preg_split('/[\s,]+/', trim((string) $document['viewBox']));

        if (count($viewBox) !== 4) {
            throw new InvalidArgumentException('SVG cần có viewBox');
        }

        // A file with only a viewBox has no size of its own, so the page would stretch or squash it.
        $document['width'] = $viewBox[2];
        $document['height'] = $viewBox[3];

        return trim(Str::after($document->asXML(), '?>'));
    }

    public static function fromLink(string $link): string
    {
        $link = trim($link);
        $isWebAddress = filter_var($link, FILTER_VALIDATE_URL) !== false && preg_match('~^https?://~i', $link) === 1;

        if (! $isWebAddress || preg_match('/\.(png|jpe?g)$/i', (string) parse_url($link, PHP_URL_PATH)) !== 1) {
            throw new InvalidArgumentException('link ảnh phải bắt đầu bằng http(s) và trỏ tới file .png hoặc .jpg');
        }

        return $link;
    }

    /**
     * Get an address that shows the picture before it is saved.
     */
    public static function previewUrl(string $image): string
    {
        return self::isSvg($image) ? 'data:image/svg+xml;base64,'.base64_encode($image) : $image;
    }

    /**
     * Save SVG code as a file and return its path. A link to one of the site's own files becomes its path too, so it
     * keeps working when the site moves to another address. Any other link is returned as it is.
     */
    public static function store(string $image): string
    {
        if (! self::isSvg($image)) {
            return Str::after($image, Storage::disk('public')->url(''));
        }

        $path = 'questions/'.Str::ulid().'.svg';
        Storage::disk('public')->put($path, $image);

        return $path;
    }

    private static function isSvg(string $image): bool
    {
        return str_starts_with($image, '<');
    }
}

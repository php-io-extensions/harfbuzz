<?php

declare(strict_types=1);

// hb_buffer_set_flags() and the flag constants, with HarfBuzz's values (hb-buffer.h).

it('registers the buffer and glyph flags with HarfBuzz\'s values', function (): void {
    expect([HB_BUFFER_FLAG_DEFAULT, HB_BUFFER_FLAG_BOT, HB_BUFFER_FLAG_EOT, HB_GLYPH_FLAG_UNSAFE_TO_BREAK])
        ->toBe([0, 1, 2, 1]);
});

it('shapes a buffer flagged as the beginning and end of its text as it shapes an unflagged one', function (): void {
    $font = hb_font_create(hb_face_create(hb_blob_create_from_file(singleFont()), 0));
    $shape = static function (?int $flags) use ($font): array {
        $buffer = hb_buffer_create();
        if (! is_null($flags)) {
            hb_buffer_set_flags($buffer, $flags);
        }
        hb_buffer_add_utf8($buffer, 'abc', -1, 0, -1);
        hb_buffer_guess_segment_properties($buffer);
        hb_shape($font, $buffer, null, 0);

        return [glyphInfos($buffer), glyphPositions($buffer)];
    };

    expect($shape(HB_BUFFER_FLAG_BOT | HB_BUFFER_FLAG_EOT))->toBe($shape(null));
})->skip(! function_exists('posi_mem_read'), 'needs ext-posi to read the buffer\'s glyph arrays');

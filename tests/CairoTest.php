<?php

declare(strict_types=1);

// hb_cairo_glyphs_from_buffer() writes a shaped buffer as cairo_glyph_t records: glyph ids, absolute origins
// in doubles with y downward, and one record more whose x and y are the summed advance.

/** A buffer of $text shaped in the single-face font with HarfBuzz's own font functions, at its em size. */
function cairoShaped(string $text, ?int $direction = null): hb_buffer_t
{
    $font = hb_font_create(hb_face_create(hb_blob_create_from_file(singleFont()), 0));
    $buffer = hb_buffer_create();
    hb_buffer_add_utf8($buffer, $text, -1, 0, -1);
    hb_buffer_guess_segment_properties($buffer);
    if (! is_null($direction)) {
        hb_buffer_set_direction($buffer, $direction);
    }
    hb_shape($font, $buffer, null, 0);

    return $buffer;
}

beforeEach(function (): void {
    if (! function_exists('hb_cairo_glyphs_from_buffer')) {
        test()->markTestSkipped('ext-harfbuzz was built without harfbuzz-cairo');
    }
    if (! function_exists('posi_mem_read')) {
        test()->markTestSkipped('needs ext-posi to read the records');
    }
});

it('writes each glyph at the sum of the advances before it, and the run\'s advance after the last', function (): void {
    $buffer = cairoShaped('abc');
    $advances = array_column(glyphPositions($buffer), 0);
    $ids = array_column(glyphInfos($buffer), 0);
    $array = posi_mem_alloc(24 * 4);
    $glyphs = $array;
    $count = 4;
    $clusters = null;
    $clusterCount = null;
    $flags = null;

    hb_cairo_glyphs_from_buffer($buffer, true, 1.0, 1.0, 0.0, 0.0, null, 0, $glyphs, $count, $clusters, $clusterCount, $flags);

    expect($glyphs)->toBe($array)
        ->and($count)->toBe(3)
        ->and(cairoGlyphs($glyphs, 4))->toBe([
            [$ids[0], 0.0, 0.0],
            [$ids[1], (float) $advances[0], 0.0],
            [$ids[2], (float) ($advances[0] + $advances[1]), 0.0],
            // HarfBuzz writes index -1 into the unsigned long, which PHP reads back as -1.
            [-1, (float) array_sum($advances), 0.0],
        ]);
    posi_mem_free($array);
});

it('divides by the scale factors and starts at the origin given', function (): void {
    $buffer = cairoShaped('ab');
    $advance = glyphPositions($buffer)[0][0];
    $array = posi_mem_alloc(24 * 3);
    $glyphs = $array;
    $count = 3;
    $clusters = null;
    $clusterCount = null;
    $flags = null;

    hb_cairo_glyphs_from_buffer($buffer, true, 64.0, 64.0, 10.0, 20.0, null, 0, $glyphs, $count, $clusters, $clusterCount, $flags);
    $records = cairoGlyphs($glyphs, 3);

    expect([$records[0][1], $records[0][2]])->toBe([10.0, 20.0])
        ->and($records[1][1])->toBe(10.0 + $advance / 64.0)
        ->and($records[2][1])->toBe(round(2 * $advance / 64.0));
    posi_mem_free($array);
});

it('allocates an array with cairo_glyph_allocate() when the one given is too short', function (): void {
    $buffer = cairoShaped('abc');
    $glyphs = 0;
    $count = 0;
    $clusters = null;
    $clusterCount = null;
    $flags = null;

    hb_cairo_glyphs_from_buffer($buffer, true, 1.0, 1.0, 0.0, 0.0, null, 0, $glyphs, $count, $clusters, $clusterCount, $flags);

    expect($glyphs)->not->toBe(0)
        ->and($count)->toBe(3)
        ->and(array_column(cairoGlyphs($glyphs, 3), 0))->toBe(array_column(glyphInfos($buffer), 0));
    cairo_glyph_free($glyphs);
})->skip(! function_exists('cairo_glyph_free'), 'needs ext-cairo to free the array cairo allocated');

it('fills one cluster for each byte of text counted in bytes', function (): void {
    $buffer = cairoShaped('abc');
    $array = posi_mem_alloc(24 * 4);
    $glyphs = $array;
    $count = 4;
    $clusterArray = posi_mem_alloc(8 * 3);
    $clusters = $clusterArray;
    $clusterCount = 3;
    $flags = 0;

    hb_cairo_glyphs_from_buffer($buffer, true, 1.0, 1.0, 0.0, 0.0, 'abc', 3, $glyphs, $count, $clusters, $clusterCount, $flags);

    expect($clusters)->toBe($clusterArray)
        ->and($clusterCount)->toBe(3)
        ->and($flags)->toBe(0)
        ->and(cairoClusters($clusters, 3))->toBe([[1, 1], [1, 1], [1, 1]]);
    posi_mem_free($array);
    posi_mem_free($clusterArray);
});

it('reports a right-to-left buffer\'s clusters as backward', function (): void {
    $buffer = cairoShaped('abc', HB_DIRECTION_RTL);
    $array = posi_mem_alloc(24 * 4);
    $glyphs = $array;
    $count = 4;
    $clusterArray = posi_mem_alloc(8 * 3);
    $clusters = $clusterArray;
    $clusterCount = 3;
    $flags = 0;

    hb_cairo_glyphs_from_buffer($buffer, true, 1.0, 1.0, 0.0, 0.0, 'abc', 3, $glyphs, $count, $clusters, $clusterCount, $flags);

    // CAIRO_TEXT_CLUSTER_FLAG_BACKWARD is 1 (cairo.h).
    expect($flags)->toBe(1)
        ->and($clusterCount)->toBe(3);
    posi_mem_free($array);
    posi_mem_free($clusterArray);
});

it('refuses a NULL array with room counted for the buffer, which HarfBuzz would write through', function (): void {
    $buffer = cairoShaped('abc');
    $glyphs = 0;
    $count = 8;
    $clusters = null;
    $clusterCount = null;
    $flags = null;

    expect(fn () => hb_cairo_glyphs_from_buffer($buffer, true, 1.0, 1.0, 0.0, 0.0, null, 0, $glyphs, $count, $clusters, $clusterCount, $flags))
        ->toThrow(ValueError::class, 'hb_cairo_glyphs_from_buffer(): Argument #9 ($glyphs) and the cluster arguments must not lead HarfBuzz to write through NULL');
});

it('refuses clusters asked for with no count or flags to write', function (): void {
    $buffer = cairoShaped('abc');
    $glyphs = 0;
    $count = 0;
    $clusters = 0;
    $clusterCount = null;
    $flags = 0;

    expect(fn () => hb_cairo_glyphs_from_buffer($buffer, true, 1.0, 1.0, 0.0, 0.0, 'abc', 3, $glyphs, $count, $clusters, $clusterCount, $flags))
        ->toThrow(ValueError::class, 'Argument #9 ($glyphs) and the cluster arguments must not lead HarfBuzz to write through NULL');
});

it('refuses clusters out of reading order, on which HarfBuzz asserts', function (): void {
    // Characters level keeps each mark's own cluster, and HarfBuzz sorts U+0316 (class 220) before U+0300 (230).
    $font = hb_font_create(hb_face_create(hb_blob_create_from_file(singleFont()), 0));
    $buffer = hb_buffer_create();
    hb_buffer_set_cluster_level($buffer, HB_BUFFER_CLUSTER_LEVEL_CHARACTERS);
    hb_buffer_add_utf8($buffer, "x\u{300}\u{316}", -1, 0, -1);
    hb_buffer_guess_segment_properties($buffer);
    hb_shape($font, $buffer, null, 0);
    $glyphs = 0;
    $count = 0;
    $clusters = 0;
    $clusterCount = 0;
    $flags = 0;

    expect(array_column(glyphInfos($buffer), 2))->toBe([0, 3, 1])
        ->and(fn () => hb_cairo_glyphs_from_buffer($buffer, true, 1.0, 1.0, 0.0, 0.0, "x\u{300}\u{316}", -1, $glyphs, $count, $clusters, $clusterCount, $flags))
        ->toThrow(ValueError::class, 'hb_cairo_glyphs_from_buffer(): Argument #1 ($buffer) must hold clusters that rise in reading order to fill clusters');
});

it('places clusters out of reading order when no clusters are asked for', function (): void {
    $font = hb_font_create(hb_face_create(hb_blob_create_from_file(singleFont()), 0));
    $buffer = hb_buffer_create();
    hb_buffer_set_cluster_level($buffer, HB_BUFFER_CLUSTER_LEVEL_CHARACTERS);
    hb_buffer_add_utf8($buffer, "x\u{300}\u{316}", -1, 0, -1);
    hb_buffer_guess_segment_properties($buffer);
    hb_shape($font, $buffer, null, 0);
    $array = posi_mem_alloc(24 * 4);
    $glyphs = $array;
    $count = 4;
    $clusters = null;
    $clusterCount = null;
    $flags = null;

    hb_cairo_glyphs_from_buffer($buffer, true, 1.0, 1.0, 0.0, 0.0, null, 0, $glyphs, $count, $clusters, $clusterCount, $flags);

    expect($count)->toBe(3);
    posi_mem_free($array);
});

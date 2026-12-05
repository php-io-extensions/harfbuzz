<?php

declare(strict_types=1);

it('shapes three monospace letters into three equal advances, clusters 0 1 2', function (): void {
    [$font, $buffer] = monoShaper('abc');
    hb_shape($font, $buffer, null, 0);

    $infoAddress = hb_buffer_get_glyph_infos($buffer, $infoCount);
    $positionAddress = hb_buffer_get_glyph_positions($buffer, $positionCount);
    $infos = records($infoAddress, $infoCount, 'L', 3);
    $positions = records($positionAddress, $positionCount, 'l', 4);

    expect($infoCount)->toBe(3)
        ->and($positionCount)->toBe(3)
        ->and($infoAddress)->not->toBe(0)
        ->and($positionAddress)->not->toBe(0)
        ->and(array_column($infos, 2))->toBe([0, 1, 2])
        ->and(array_unique(array_column($positions, 0)))->toHaveCount(1)
        ->and($positions[0][0])->toBeGreaterThan(0);
})->skip(! function_exists('posi_mem_read'), 'needs ext-posi to read the buffer\'s glyph arrays');

it('answers the same arrays until the buffer changes', function (): void {
    [$font, $buffer] = monoShaper('abc');
    hb_shape($font, $buffer, null, 0);

    expect(hb_buffer_get_glyph_infos($buffer, $count))->toBe(hb_buffer_get_glyph_infos($buffer, $again))
        ->and(hb_buffer_get_glyph_positions($buffer, $count))->toBe(hb_buffer_get_glyph_positions($buffer, $again));
});

it('keeps a combining mark in its base character cluster', function (): void {
    [$font, $buffer] = monoShaper("e\u{0301}");
    hb_shape($font, $buffer, null, 0);

    expect(array_values(array_unique(array_column(glyphInfos($buffer), 2))))->toBe([0]);
})->skip(! function_exists('posi_mem_read'), 'needs ext-posi to read the buffer\'s glyph arrays');

it('shapes invalid UTF-8 as U+FFFD with its own cluster', function (): void {
    [$font, $buffer] = monoShaper("a\xFFb");

    expect(array_column(glyphInfos($buffer), 0))->toBe([0x61, 0xFFFD, 0x62]);
    hb_shape($font, $buffer, null, 0);

    expect(array_column(glyphInfos($buffer), 2))->toBe([0, 1, 2]);
})->skip(! function_exists('posi_mem_read'), 'needs ext-posi to read the buffer\'s glyph arrays');

it('parses a feature string and passes features to hb_shape', function (): void {
    expect(hb_feature_from_string('-kern', -1, $feature))->toBeTrue()
        ->and($feature)->toBeInstanceOf(hb_feature_t::class)
        ->and($feature->value)->toBe(0)
        ->and($feature->start)->toBe(HB_FEATURE_GLOBAL_START)
        ->and($feature->end)->toBe(HB_FEATURE_GLOBAL_END);

    [$font, $buffer] = monoShaper('AV');
    hb_shape($font, $buffer, [$feature], 1);

    expect(hb_buffer_get_length($buffer))->toBe(2);
});

it('answers a count of 0 for an empty buffer', function (): void {
    $buffer = hb_buffer_create();
    hb_buffer_get_glyph_infos($buffer, $infos);
    hb_buffer_get_glyph_positions($buffer, $positions);

    expect([$infos, $positions])->toBe([0, 0]);
});

it('sets direction, script, language and cluster level as HarfBuzz reads them', function (): void {
    [$font, $buffer] = monoShaper('ab');
    hb_buffer_reset($buffer);
    hb_buffer_add_utf8($buffer, 'ab', -1, 0, -1);
    hb_buffer_set_direction($buffer, HB_DIRECTION_RTL);
    hb_buffer_set_script($buffer, HB_SCRIPT_LATIN);
    hb_buffer_set_language($buffer, hb_language_from_string('en', -1));
    hb_buffer_set_cluster_level($buffer, HB_BUFFER_CLUSTER_LEVEL_CHARACTERS);
    hb_shape($font, $buffer, null, 0);

    // Right to left: the glyph for 'b' (cluster 1) comes first.
    expect(array_column(glyphInfos($buffer), 2))->toBe([1, 0]);
})->skip(! function_exists('posi_mem_read'), 'needs ext-posi to read the buffer\'s glyph arrays');

it('reads a script from an ISO 15924 tag as HarfBuzz does', function (): void {
    expect(hb_script_from_iso15924_tag(0x4C61746E))->toBe(HB_SCRIPT_LATIN)
        ->and(hb_script_from_iso15924_tag(0x61726162))->toBe(HB_SCRIPT_ARABIC)
        ->and(hb_script_from_iso15924_tag(0x48616E74))->toBe(HB_SCRIPT_HAN)
        ->and(hb_script_from_iso15924_tag(0))->toBe(HB_SCRIPT_INVALID);
});

it('reads a script from a string of up to four bytes as HarfBuzz does', function (): void {
    expect(hb_script_from_string('Latn', -1))->toBe(HB_SCRIPT_LATIN)
        ->and(hb_script_from_string('ARAB', 4))->toBe(HB_SCRIPT_ARABIC)
        ->and(hb_script_from_string('Latn', 2))->toBe(HB_SCRIPT_UNKNOWN)
        ->and(hb_script_from_string('Latn', 64))->toBe(HB_SCRIPT_LATIN)
        ->and(hb_script_from_string('', -1))->toBe(HB_SCRIPT_INVALID);
});

it('follows the FreeType size after hb_ft_font_changed, whatever scale was set before', function (): void {
    // HarfBuzz 8.3's hb-ft takes advances from the FreeType size and ignores hb_font_set_scale; 9 and newer
    // scale them. hb_ft_font_changed sets the scale from the FreeType size on both.
    [$font, $buffer, $face] = monoShaper('a');
    hb_shape($font, $buffer, null, 0);
    $before = glyphPositions($buffer)[0][0];

    hb_font_set_scale($font, 5 * 32 * 64, 5 * 32 * 64);
    FT_Set_Pixel_Sizes($face, 0, 64);
    hb_ft_font_changed($font);
    hb_buffer_reset($buffer);
    hb_buffer_add_utf8($buffer, 'a', -1, 0, -1);
    hb_buffer_guess_segment_properties($buffer);
    hb_shape($font, $buffer, null, 0);

    expect(glyphPositions($buffer)[0][0])->toBe(2 * $before);
})->skip(! function_exists('posi_mem_read'), 'needs ext-posi to read the buffer\'s glyph arrays');

<?php

/** @generate-class-entries */

/**
 * An hb_buffer_t. One PHP object per native pointer; dropping it does not call hb_buffer_destroy().
 * fromPointer() trusts any address other than 0.
 */
final class hb_buffer_t
{
    private function __construct() {}

    public function pointer(): int {}

    public static function fromPointer(int $pointer): static {}
}

/** An hb_language_t. HarfBuzz interns languages for the process: there is no destroy call. */
final class hb_language_t
{
    private function __construct() {}

    public function pointer(): int {}

    public static function fromPointer(int $pointer): static {}
}

function hb_buffer_create(): hb_buffer_t {}

function hb_buffer_destroy(hb_buffer_t $buffer): void {}

function hb_buffer_reset(hb_buffer_t $buffer): void {}

function hb_buffer_add_utf8(hb_buffer_t $buffer, string $text, int $text_length, int $item_offset, int $item_length): void {}

function hb_buffer_guess_segment_properties(hb_buffer_t $buffer): void {}

function hb_buffer_set_direction(hb_buffer_t $buffer, int $direction): void {}

function hb_buffer_set_script(hb_buffer_t $buffer, int $script): void {}

function hb_buffer_set_language(hb_buffer_t $buffer, hb_language_t $language): void {}

function hb_language_from_string(string $str, int $len): hb_language_t {}

function hb_script_from_iso15924_tag(int $tag): int {}

function hb_script_from_string(string $str, int $len): int {}

function hb_buffer_set_cluster_level(hb_buffer_t $buffer, int $cluster_level): void {}

function hb_buffer_set_flags(hb_buffer_t $buffer, int $flags): void {}

function hb_buffer_get_length(hb_buffer_t $buffer): int {}

/**
 * The address of the buffer's hb_glyph_info_t array, which the buffer owns until it is next changed or destroyed;
 * $length is the count HarfBuzz writes. Each record is five 32-bit fields: codepoint, mask, cluster and HarfBuzz's
 * two private ones.
 */
function hb_buffer_get_glyph_infos(hb_buffer_t $buffer, ?int &$length): int {}

/**
 * The address of the buffer's hb_glyph_position_t array, which the buffer owns until it is next changed or
 * destroyed, or 0 when it has none; $length is the count HarfBuzz writes. Each record is five 32-bit fields:
 * x_advance, y_advance, x_offset, y_offset and HarfBuzz's private one.
 */
function hb_buffer_get_glyph_positions(hb_buffer_t $buffer, ?int &$length): int {}

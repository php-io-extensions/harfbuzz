<?php

/**
 * hb-cairo: built and registered only when ext-harfbuzz was configured against harfbuzz-cairo.
 *
 * @generate-function-entries
 */

/**
 * $glyphs is the address of a cairo_glyph_t array holding $num_glyphs entries, or 0 with $num_glyphs 0. When
 * that array is shorter than the buffer's length plus one, HarfBuzz allocates one with cairo_glyph_allocate()
 * and writes its address to $glyphs; the caller frees it with cairo_glyph_free(). $num_glyphs comes back as the
 * buffer's length, and the array holds one entry more, whose x and y are the summed advance. $clusters,
 * $num_clusters and $cluster_flags work the same way for cairo_text_cluster_t; null passes NULL.
 */
function hb_cairo_glyphs_from_buffer(hb_buffer_t $buffer, bool $utf8_clusters, float $x_scale_factor, float $y_scale_factor, float $x, float $y, ?string $utf8, int $utf8_len, int &$glyphs, int &$num_glyphs, ?int &$clusters, ?int &$num_clusters, ?int &$cluster_flags): void {}

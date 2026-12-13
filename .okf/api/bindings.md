---
type: API
title: Bindings
description: Every bound HarfBuzz function, handle, struct and constant group, by the stub that declares it.
resource: stubs/
tags: [harfbuzz, api]
status: draft
generated: { by: claude/opus-5.5, at: 2026-12-12T12:00:00-05:00 }
sources:
  - id: stubs
    resource: stubs/
    title: The stubs
---

# Overview

| Stub | C file | Functions | Classes |
|---|---|---|---|
| `harfbuzz.stub.php` | `src/harfbuzz.c` | — | — (constants `HB_DIRECTION_*`, `HB_SCRIPT_*`, `HB_BUFFER_CLUSTER_LEVEL_*`, `HB_BUFFER_FLAG_DEFAULT`, `HB_BUFFER_FLAG_BOT`, `HB_BUFFER_FLAG_EOT`, `HB_GLYPH_FLAG_UNSAFE_TO_BREAK`, `HB_FEATURE_GLOBAL_*`) |
| `hb_face.stub.php` | `src/hb_face.c` | `hb_blob_create_from_file`, `hb_blob_destroy`, `hb_face_count`, `hb_face_create`, `hb_face_destroy` | `hb_blob_t`, `hb_face_t` |
| `hb_font.stub.php` | `src/hb_font.c` | `hb_font_create`, `hb_font_destroy`, `hb_font_set_scale`, `hb_font_set_variations` | `hb_font_t`, `hb_variation_t` |
| `hb_ft.stub.php` | `src/hb_ft.c` | `hb_ft_font_create_referenced`, `hb_ft_font_changed`; registered only when ext-freetype is loaded | — |
| `hb_cairo.stub.php` | `src/hb_cairo.c` | `hb_cairo_glyphs_from_buffer`; built and registered only when `config.m4` finds `harfbuzz-cairo` (`PHPHB_HAVE_HB_CAIRO`) | — |
| `hb_buffer.stub.php` | `src/hb_buffer.c` | `hb_buffer_create`, `hb_buffer_destroy`, `hb_buffer_reset`, `hb_buffer_add_utf8`, `hb_buffer_guess_segment_properties`, `hb_buffer_set_direction`, `hb_buffer_set_script`, `hb_buffer_set_language`, `hb_language_from_string`, `hb_script_from_iso15924_tag`, `hb_script_from_string`, `hb_buffer_set_cluster_level`, `hb_buffer_set_flags`, `hb_buffer_get_length`, `hb_buffer_get_glyph_infos`, `hb_buffer_get_glyph_positions` (each the address of the array the buffer keeps) | `hb_buffer_t`, `hb_language_t` |
| `hb_shape.stub.php` | `src/hb_shape.c` | `hb_shape`, `hb_feature_from_string` | `hb_feature_t` |

[^stubs]: The stubs

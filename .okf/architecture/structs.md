---
type: Module
title: Structs
description: Glyph infos and positions as the addresses the buffer keeps, the feature list copied in, and the length refusals.
resource: src/hb_shape.c
tags: [harfbuzz, structs]
status: draft
generated: { by: claude/opus-5.5, at: 2026-12-04T18:30:00-05:00 }
sources:
  - id: shape
    resource: src/hb_shape.c
    title: hb_shape and phphb_features
---

# Overview

A struct class is `final`, not cloneable, not serializable, with one typed public property per C field under the C name, zero by default, and no constructor (`phphb_struct_setup`).

`hb_buffer_get_glyph_infos` and `hb_buffer_get_glyph_positions` return the address of the array HarfBuzz returns, an `int`, and write HarfBuzz's count to the by-reference `$length`; nothing is copied. The buffer owns each array until it is next changed or destroyed. Each `hb_glyph_info_t` is five 32-bit fields (`codepoint`, `mask`, `cluster`, two private) and each `hb_glyph_position_t` five (`x_advance`, `y_advance`, `x_offset`, `y_offset`, one private), so a reader steps 20 bytes a glyph. A buffer with no positions answers 0.

`hb_shape` copies its `hb_feature_t` list into a C array (`phphb_features`, a `helpers.marshal` function that throws `TypeError` for an element that is not an `hb_feature_t`). A property that was `unset()` is read without the silent flag, so PHP throws its uninitialized-property `Error` and HarfBuzz is not called. `$num_features` is passed as given, after the refusal of a negative count or a count past the list (site `harfbuzz-num-features`).[^shape]

`hb_font_set_variations` copies its `hb_variation_t` list (`tag` int, `value` float) the same way (`phphb_variations`, in `src/hb_font.c`), and refuses a `$variations_length` below 0 or past the list (site `harfbuzz-variations-length`).

HarfBuzz reads the lengths it is given: `hb_buffer_add_utf8` refuses a `$text_length` other than -1 past the string, and an item (`$item_offset`, `$item_length`) outside the text, which HarfBuzz 8.3 reads past (`harfbuzz-utf8-length`), `hb_language_from_string` a `$len` past the string (`harfbuzz-language-length`). `hb_feature_from_string` and `hb_script_from_string` stop at the string's terminating NUL, and the latter reads at most four bytes, so their `$len` passes through.

[^shape]: hb_shape and phphb_features

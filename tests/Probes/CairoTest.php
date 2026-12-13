<?php

declare(strict_types=1);

// Sites harfbuzz-cairo-null-array and harfbuzz-cairo-cluster-order (outcome 1): hb_cairo_glyphs_from_buffer()
// writes through the arrays and counts it is given, and asserts that clusters rise in reading order.

beforeEach(function (): void {
    requireProbeBuild();
    if (! function_exists('hb_cairo_glyphs_from_buffer')) {
        test()->markTestSkipped('ext-harfbuzz was built without harfbuzz-cairo');
    }
});

it('refuses a NULL array with room counted for the buffer, which HarfBuzz writes through (SIGSEGV) without the refusal', function (): void {
    $code = <<<'PHP'
        hb_buffer_add_utf8($buffer, 'abc', -1, 0, -1);
        hb_buffer_guess_segment_properties($buffer);
        hb_shape($font, $buffer, null, 0);
        $glyphs = 0;
        $count = 8;
        $clusters = null;
        $clusterCount = null;
        $flags = null;
        hb_cairo_glyphs_from_buffer($buffer, true, 1.0, 1.0, 0.0, 0.0, null, 0, $glyphs, $count, $clusters, $clusterCount, $flags);

        return $count;
    PHP;

    $kept = hbChild($code);
    $off = hbChild($code, 'harfbuzz-cairo-null-array');

    expect($kept['signal'])->toBeNull()
        ->and($kept['threw'])->toStartWith('ValueError: hb_cairo_glyphs_from_buffer(): Argument #9 ($glyphs) and the cluster arguments must not lead HarfBuzz to write through NULL')
        ->and($off['signal'])->toBeIn([PROBE_SIGSEGV, PROBE_SIGBUS]);
});

it('refuses clusters asked for with no count, which HarfBuzz reads through NULL (SIGSEGV) without the refusal', function (): void {
    $code = <<<'PHP'
        hb_buffer_add_utf8($buffer, 'abc', -1, 0, -1);
        hb_buffer_guess_segment_properties($buffer);
        hb_shape($font, $buffer, null, 0);
        $glyphs = 0;
        $count = 0;
        $clusters = 0;
        $clusterCount = null;
        $flags = 0;
        hb_cairo_glyphs_from_buffer($buffer, true, 1.0, 1.0, 0.0, 0.0, 'abc', 3, $glyphs, $count, $clusters, $clusterCount, $flags);

        return $count;
    PHP;

    $kept = hbChild($code);
    $off = hbChild($code, 'harfbuzz-cairo-null-array');

    expect($kept['threw'])->toStartWith('ValueError: hb_cairo_glyphs_from_buffer(): Argument #9 ($glyphs)')
        ->and($off['signal'])->toBeIn([PROBE_SIGSEGV, PROBE_SIGBUS]);
});

it('refuses clusters out of reading order, on which a HarfBuzz built with assertions aborts (SIGABRT)', function (): void {
    $code = <<<'PHP'
        hb_buffer_set_cluster_level($buffer, HB_BUFFER_CLUSTER_LEVEL_CHARACTERS);
        hb_buffer_add_utf8($buffer, "x\u{300}\u{316}", -1, 0, -1);
        hb_buffer_guess_segment_properties($buffer);
        hb_shape($font, $buffer, null, 0);
        $glyphs = 0;
        $count = 0;
        $clusters = 0;
        $clusterCount = 0;
        $flags = 0;
        hb_cairo_glyphs_from_buffer($buffer, true, 1.0, 1.0, 0.0, 0.0, "x\u{300}\u{316}", -1, $glyphs, $count, $clusters, $clusterCount, $flags);

        return $clusterCount;
    PHP;

    $kept = hbChild($code);

    expect($kept['signal'])->toBeNull()
        ->and($kept['threw'])->toBe('ValueError: hb_cairo_glyphs_from_buffer(): Argument #1 ($buffer) must hold clusters that rise in reading order to fill clusters');
    // Debian's and Ubuntu's HarfBuzz keep assertions; Homebrew's is built without them and passes through.
    if (PHP_OS_FAMILY === 'Linux') {
        expect(hbChild($code, 'harfbuzz-cairo-cluster-order')['signal'])->toBe(6);
    }
});

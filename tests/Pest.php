<?php

declare(strict_types=1);

if (! extension_loaded('harfbuzz')) {
    throw new RuntimeException('The harfbuzz extension is not loaded; run ./install-macos.sh or ./install-debian-trixie.sh');
}

/** The monospace test font: Menlo (face 0 of the collection) on macOS, DejaVu Sans Mono on Linux. */
function monoFont(): string
{
    return PHP_OS_FAMILY === 'Darwin'
        ? '/System/Library/Fonts/Menlo.ttc'
        : '/usr/share/fonts/truetype/dejavu/DejaVuSansMono.ttf';
}

/** A font file holding one face, not a collection: Monaco on macOS, DejaVu Sans Mono on Linux. */
function singleFont(): string
{
    return PHP_OS_FAMILY === 'Darwin'
        ? '/System/Library/Fonts/Monaco.ttf'
        : '/usr/share/fonts/truetype/dejavu/DejaVuSansMono.ttf';
}

/**
 * Writes singleFont() as a collection of one face ('ttcf' 1.0), and answers its path: the font's tables
 * follow a 16-byte collection header, so each table record's offset moves 16 on. Removed at shutdown.
 */
function collectionOfOne(): string
{
    $font = file_get_contents(singleFont());
    for ($i = 0, $tables = unpack('n', $font, 4)[1]; $i < $tables; $i++) {
        $record = 12 + 16 * $i + 8;
        $font = substr_replace($font, pack('N', unpack('N', $font, $record)[1] + 16), $record, 4);
    }
    $path = tempnam(sys_get_temp_dir(), 'hb-collection');
    file_put_contents($path, 'ttcf'.pack('N3', 0x00010000, 1, 16).$font);
    register_shutdown_function(static fn () => @unlink($path));

    return $path;
}

/**
 * Writes a variable font the tests know every value of, and answers its path: 1000 units an em, one
 * axis 'wght' 100..400..900, and 'A' (glyph 1) 500 wide at the default, 200 wider at the axis maximum
 * and 100 narrower at its minimum ('HVAR'). The file is removed at shutdown.
 */
function variableFont(): string
{
    $f2dot14 = static fn (float $v): string => pack('n', ((int) round($v * 16384)) & 0xFFFF);
    $regions = [[1.0, 200], [-1.0, -100]];
    $list = pack('n2', 1, count($regions));
    $deltas = ['', ''];
    foreach ($regions as [$peak, $delta]) {
        $list .= $f2dot14(min(0.0, $peak)).$f2dot14($peak).$f2dot14(max(0.0, $peak));
        $deltas[0] .= pack('n', 0);
        $deltas[1] .= pack('n', $delta & 0xFFFF);
    }
    $data = pack('n3', 2, count($regions), count($regions)).pack('n*', ...array_keys($regions)).$deltas[0].$deltas[1];
    $tables = [
        'head' => pack('N4n2', 0x00010000, 0, 0, 0x5F0F3CF5, 0, 1000).str_repeat("\0", 16).pack('n9', 0, 0, 0, 0, 0, 8, 2, 1, 0),
        'hhea' => pack('Nn3', 0x00010000, 800, -200 & 0xFFFF, 0).str_repeat("\0", 24).pack('n', 2),
        'maxp' => pack('Nn', 0x00005000, 2),
        'hmtx' => pack('n4', 500, 0, 500, 0),
        'cmap' => pack('n4N', 0, 1, 3, 10, 12).pack('n2N6', 12, 0, 28, 0, 1, 0x41, 0x41, 1),
        'fvar' => pack('n8', 1, 0, 16, 2, 1, 20, 0, 8).'wght'.pack('N3n2', 100 << 16, 400 << 16, 900 << 16, 0, 256),
        'HVAR' => pack('n2N4', 1, 0, 20, 0, 0, 0).pack('nNnN', 1, 12, 1, 12 + strlen($list)).$list.$data,
    ];
    $directory = $body = '';
    $at = 12 + 16 * count($tables);
    foreach ($tables as $tag => $table) {
        $directory .= $tag.pack('N3', 0, $at + strlen($body), strlen($table));
        $body .= $table.str_repeat("\0", (4 - strlen($table) % 4) % 4);
    }
    $path = tempnam(sys_get_temp_dir(), 'hb-variable').'.ttf';
    file_put_contents($path, pack('Nn4', 0x00010000, count($tables), 0, 0, 0).$directory.$body);
    register_shutdown_function(static function () use ($path): void {
        @unlink($path);
        @unlink(substr($path, 0, -4));
    });

    return $path;
}

/** The loaded HarfBuzz library's version, as the extension's info table shows it. */
function hbVersion(): string
{
    ob_start();
    (new ReflectionExtension('harfbuzz'))->info();
    $info = (string) ob_get_clean();

    return preg_match('/HarfBuzz library => (\S+)/', $info, $m) === 1 ? $m[1] : '';
}

/**
 * The $extension module file this PHP loaded: the `extension=` line naming it in the loaded ini files, a
 * bare name resolved in extension_dir. Throws when no ini file loads it.
 */
function extensionModule(string $extension): string
{
    $files = array_filter([php_ini_loaded_file() ?: '', ...array_map('trim', explode(',', php_ini_scanned_files() ?: ''))]);
    foreach ($files as $file) {
        // The module's own name, so posi is not taken for posix.
        if (preg_match('/^\s*extension\s*=\s*"?((?:[^"\s;]*\/)?'.$extension.'(?:\.so)?)\s*"?\s*$/m', (string) file_get_contents($file), $m) === 1) {
            $module = $m[1];
            if (! str_contains($module, '/')) {
                $module = ini_get('extension_dir').'/'.(str_contains($module, '.') ? $module : $module.'.so');
            }
            is_file($module) || throw new RuntimeException("The ini file {$file} loads {$m[1]}, which is not a file: {$module}");

            return $module;
        }
    }

    throw new RuntimeException("No loaded ini file has an extension= line for {$extension}; enable it through an ini file, not -d");
}

/** The $count bytes at $address: copied into memory ext-posi holds, read there, and that memory freed. */
function bytesAt(int $address, int $count): string
{
    $copy = posi_mem_alloc($count);
    memcpy($copy, $address, $count);
    $bytes = posi_mem_read($copy, $count);
    posi_mem_free($copy);

    return $bytes;
}

/**
 * The first $fields of each of $count records at $address, each record five 32-bit values unpacked by $format (L
 * unsigned, l signed): HarfBuzz's hb_glyph_info_t and hb_glyph_position_t, read where the buffer keeps them.
 *
 * @return list<list<int>>
 */
function records(int $address, int $count, string $format, int $fields): array
{
    if ($count === 0) {
        return [];
    }
    $values = array_values(unpack($format.'*', bytesAt($address, 20 * $count)));

    return array_map(static fn (int $i): array => array_slice($values, 5 * $i, $fields), range(0, $count - 1));
}

/** @return list<array{int, int, int}> the buffer's glyph infos: codepoint, mask and cluster */
function glyphInfos(hb_buffer_t $buffer): array
{
    return records(hb_buffer_get_glyph_infos($buffer, $count), $count, 'L', 3);
}

/** @return list<array{int, int, int, int}> the buffer's glyph positions: x and y advance, x and y offset */
function glyphPositions(hb_buffer_t $buffer): array
{
    return records(hb_buffer_get_glyph_positions($buffer, $count), $count, 'l', 4);
}

/**
 * The $count cairo_glyph_t records at $address: an unsigned long index, then x and y as doubles, 24 bytes each.
 *
 * @return list<array{int, float, float}>
 */
function cairoGlyphs(int $address, int $count): array
{
    $bytes = bytesAt($address, 24 * $count);

    return array_map(static function (int $i) use ($bytes): array {
        $record = unpack('Pindex/ex/ey', $bytes, 24 * $i);

        return [$record['index'], $record['x'], $record['y']];
    }, range(0, $count - 1));
}

/**
 * The $count cairo_text_cluster_t records at $address: num_bytes, then num_glyphs, two ints each.
 *
 * @return list<array{int, int}>
 */
function cairoClusters(int $address, int $count): array
{
    $values = array_values(unpack('l*', bytesAt($address, 8 * $count)));

    return array_map(static fn (int $i): array => [$values[2 * $i], $values[2 * $i + 1]], range(0, $count - 1));
}

/** Signal numbers a child process dies by (SIGBUS is 10 on macOS, 7 on Linux). */
const PROBE_SIGBUS = PHP_OS_FAMILY === 'Darwin' ? 10 : 7;
const PROBE_SIGSEGV = 11;

/**
 * Skips a tests/Probes test unless the loaded ext-harfbuzz is a probe build (--enable-harfbuzz-probes),
 * the only build where env PHPHB_PROBE_OFF turns a kept refusal off.
 */
function requireProbeBuild(): void
{
    if (! defined('PHPHB_PROBES')) {
        test()->markTestSkipped('ext-harfbuzz is not a probe build (configure --enable-harfbuzz-probes): PHPHB_PROBES is undefined');
    }
}

/** Electric Fence, the guard-page allocator Linux children run under when it is installed (apt install electric-fence). */
const PROBE_EFENCE = '/usr/lib/libefence.so';

/**
 * Skips a probe whose crash is a short read past PHP memory: only guard pages make it fault every time,
 * libgmalloc's on macOS and Electric Fence's on Linux; without them it lands in mapped heap or not as the
 * allocator lays it out.
 */
function requireGuardPages(): void
{
    if (PHP_OS_FAMILY !== 'Darwin' && ! is_file(PROBE_EFENCE)) {
        test()->markTestSkipped('the probe faults its over-read at a guard page: libgmalloc on macOS, Electric Fence on Linux ('.PROBE_EFENCE.' is not installed)');
    }
}

/**
 * Runs $code in a child of this PHP, with the same ini configuration, after it opens the mono
 * face at 32 pixels ($face), an hb-ft font over it ($font) and an empty buffer ($buffer). The code is a
 * function body that uses those three: what it returns comes back as 'result' (JSON), a throw as 'threw'
 * ("Class: message"). $siteOff names the kept site env PHPHB_PROBE_OFF turns off (a probe build only);
 * null keeps every site. The child runs with Zend's allocator off under libgmalloc on macOS, so a read of
 * freed or short memory faults; on Linux $guardPages runs it so under Electric Fence, for a probe that
 * called requireGuardPages().
 *
 * @return array{signal: ?int, exit: ?int, result: mixed, threw: ?string, survived: bool, stdout: string, stderr: string}
 */
function hbChild(string $code, ?string $siteOff = null, bool $guardPages = false): array
{
    $font = monoFont();
    $script = <<<PHP
    <?php
    declare(strict_types=1);
    FT_Init_FreeType(\$library);
    FT_New_Face(\$library, '{$font}', 0, \$face);
    FT_Set_Pixel_Sizes(\$face, 0, 32);
    \$font = hb_ft_font_create_referenced(\$face);
    \$buffer = hb_buffer_create();
    try {
        \$result = (static function () use (\$library, \$face, \$font, \$buffer) {
    {$code}
        })();
        echo "\\nRESULT ", json_encode(\$result, JSON_PRESERVE_ZERO_FRACTION | JSON_PARTIAL_OUTPUT_ON_ERROR), "\\n";
    } catch (Throwable \$t) {
        echo "\\nREFUSED ", get_class(\$t), ': ', \$t->getMessage(), "\\n";
    }
    echo "SURVIVED\\n";
    PHP;

    $base = tempnam(sys_get_temp_dir(), 'hb-child');
    $file = $base.'.php';
    file_put_contents($file, $script);

    $env = getenv();
    unset($env['PHPHB_PROBE_OFF'], $env['DYLD_INSERT_LIBRARIES'], $env['LD_PRELOAD'], $env['USE_ZEND_ALLOC']);
    $env['XDEBUG_MODE'] = 'off';
    if (!is_null($siteOff)) {
        $env['PHPHB_PROBE_OFF'] = $siteOff;
    }
    if (PHP_OS_FAMILY === 'Darwin') {
        $env['DYLD_INSERT_LIBRARIES'] = '/usr/lib/libgmalloc.dylib';
        $env['USE_ZEND_ALLOC'] = '0';
    } elseif ($guardPages && is_file(PROBE_EFENCE)) {
        $env['LD_PRELOAD'] = PROBE_EFENCE;
        // glibc and PHP expect 16-byte aligned blocks; Electric Fence's default alignment crashes PHP at start.
        $env['EF_ALIGNMENT'] = '16';
        $env['EF_ALLOW_MALLOC_0'] = '1';
        $env['USE_ZEND_ALLOC'] = '0';
    }

    // No -n: the child reads the same ini files and PHP_INI_SCAN_DIR as this PHP, so it loads the same modules.
    $process = proc_open([PHP_BINARY, '-d', 'memory_limit=128M', $file],
        [0 => ['file', '/dev/null', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, null, $env);
    $stdout = (string) stream_get_contents($pipes[1]);
    $stderr = (string) stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    do {
        $status = proc_get_status($process);
    } while ($status['running'] && is_null(usleep(10_000)));
    proc_close($process);
    @unlink($base);
    @unlink($file);

    return [
        'signal' => $status['signaled'] ? $status['termsig'] : null,
        'exit' => $status['signaled'] ? null : $status['exitcode'],
        'result' => preg_match('/^RESULT (.*)$/m', $stdout, $m) === 1 ? json_decode($m[1], true) : null,
        'threw' => preg_match('/^REFUSED (.*)$/m', $stdout, $m) === 1 ? $m[1] : null,
        'survived' => str_contains($stdout, "SURVIVED\n"),
        'stdout' => $stdout,
        'stderr' => $stderr,
    ];
}

/**
 * The mono face at 32 pixels through ext-freetype, an hb-ft font over it, and a buffer holding $text
 * with its segment properties guessed. The library and face live as long as the font.
 *
 * @return array{0: hb_font_t, 1: hb_buffer_t, 2: FT_Face}
 */
function monoShaper(string $text): array
{
    static $faces = [];

    FT_Init_FreeType($library) === 0 || throw new RuntimeException('FT_Init_FreeType failed');
    FT_New_Face($library, monoFont(), 0, $face) === 0 || throw new RuntimeException('FT_New_Face failed for '.monoFont());
    FT_Set_Pixel_Sizes($face, 0, 32);
    $faces[] = [$library, $face];

    $font = hb_ft_font_create_referenced($face);
    $buffer = hb_buffer_create();
    hb_buffer_add_utf8($buffer, $text, -1, 0, -1);
    hb_buffer_guess_segment_properties($buffer);

    return [$font, $buffer, $face];
}

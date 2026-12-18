<?php

return function () {
    $root = dirname(__DIR__);
    $inventory = json_decode(file_get_contents($root . '/scripts/icon-originals.json'), true, 512, JSON_THROW_ON_ERROR);
    $expectedVectors = 0;

    foreach ($inventory as $original) {
        test_assert_same(strtolower($original['sha256']), hash_file('sha256', $root . '/img/' . $original['file']), 'Original icon must remain unchanged: ' . $original['file']);
        if (!preg_match('/\.(png|bmp)$/', $original['file'])) {
            continue;
        }
        $path = $root . '/img/vector/' . $original['file'] . '.svg';
        if (preg_match('/^(vacation|business_trip)[123]\.png$/', $original['file'])) {
            test_assert_true(!file_exists($path), 'Countdown icons must retain their raster artwork');
            continue;
        }
        $expectedVectors++;
        test_assert_true(is_file($path), 'Standalone vector must exist: ' . $original['file']);
        $svg = file_get_contents($path);
        $dimensions = 'width="' . $original['width'] . '" height="' . $original['height'] . '" viewBox="0 0 ' . $original['width'] . ' ' . $original['height'] . '"';
        test_assert_true(strpos($svg, $dimensions) !== false, 'Vector must preserve original dimensions: ' . $original['file']);
        test_assert_same(0, preg_match('/<(?:image|script|foreignObject)\b/i', $svg), 'Vector must not embed raster images or executable content');
        preg_match_all('/\bid="([^"]+)"/', $svg, $ids);
        test_assert_same(count($ids[1]), count(array_unique($ids[1])), 'Standalone SVG IDs must be unique');
        preg_match_all('/\bhref="([^"]+)"/', $svg, $references);
        foreach ($references[1] as $reference) {
            test_assert_true($reference[0] === '#' && in_array(substr($reference, 1), $ids[1], true), 'SVG references must resolve inside the same file');
        }
    }
    test_assert_same($expectedVectors, count(glob($root . '/img/vector/*.svg')), 'Every standalone SVG must belong to the inventory');

    $runtimeFiles = glob($root . '/*.php');
    foreach (array('inc', 'ajax', 'js', 'views', 'style', 'php_tori') as $directory) {
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/' . $directory, FilesystemIterator::SKIP_DOTS));
        foreach ($iterator as $file) {
            if ($file->isFile() && preg_match('/\.(php|js|css)$/', $file->getFilename())) {
                $runtimeFiles[] = $file->getPathname();
            }
        }
    }
    foreach ($runtimeFiles as $path) {
        $source = file_get_contents($path);
        preg_match_all('/vector\/[A-Za-z0-9_-]+\.(?:png|bmp)\.svg/', $source, $references);
        foreach ($references[0] as $reference) {
            test_assert_true(is_file($root . '/img/' . $reference), 'Referenced vector must exist: ' . $reference);
        }
        preg_match_all('/(?<![A-Za-z0-9_-])([A-Za-z0-9_-]+\.(?:png|bmp))(?![A-Za-z0-9_.-])/', $source, $rasterReferences);
        foreach ($rasterReferences[1] as $reference) {
            test_assert_true(preg_match('/^(vacation|business_trip)[123]\.png$/', $reference) === 1, 'Only countdowns may use raster icons: ' . basename($path) . ': ' . $reference);
        }
    }
    $presence = file_get_contents($root . '/views/index_page.php');
    foreach (array('vacation', 'business_trip') as $event) {
        foreach (array(1, 2, 3) as $days) {
            test_assert_true(strpos($presence, "'" . $event . $days . ".png'") !== false, 'Presence must preserve the original countdown icon');
        }
    }
};

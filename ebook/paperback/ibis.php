<?php

// Paperback (6 x 9 in) build for Amazon KDP: the ebook settings with print page size and margins.
// The ibis-build-action builds it with the ebook's chapters and makes the cover from cover.json.
$config = require __DIR__ . '/../en/ibis.php';

return array_merge($config, [
    'document' => [
        'format' => [152.4, 228.6],
        // 0.75 in on both sides, enough for the gutter of books up to 700 pages
        'margin_left' => 19.05,
        'margin_right' => 19.05,
        'margin_bottom' => 16,
        'margin_top' => 16,
    ],
    // Start a new page only at chapters, not at every section
    'breakLevel' => 1,
    // No cover page: KDP takes the cover as a separate file
    'cover' => ['image' => 'none.jpg'],
]);

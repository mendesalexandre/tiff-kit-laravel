<?php

return [
    // Path to the tiffkit binary (https://github.com/mendesalexandre/tiff-kit/releases).
    'binary' => env('TIFFKIT_BIN', 'tiffkit'),

    // Seconds before a conversion is killed. Large books can take a while; 0 disables the limit.
    'timeout' => (int) env('TIFFKIT_TIMEOUT', 600),

    // PDF/A part used by toPdf(): 2 (PDF/A-2b), 3 (PDF/A-3b) or 0 for a plain PDF 1.7 (NOT PDF/A).
    'pdfa_mode' => (int) env('TIFFKIT_PDFA_MODE', 3),

    // Resolution assumed when a TIFF does not store one (defines the PDF page size).
    'default_dpi' => (float) env('TIFFKIT_DEFAULT_DPI', 300),

    // Parallel files for the *Many methods.
    'jobs' => (int) env('TIFFKIT_JOBS', 1),
];

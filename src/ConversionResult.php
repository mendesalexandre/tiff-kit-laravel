<?php

namespace TiffKit\Laravel;

final readonly class ConversionResult
{
    /** @param list<string> $outputs PDF: one file; PNG: one file per page. */
    public function __construct(
        public string $file,
        public int $pages,
        public array $outputs,
    ) {}
}

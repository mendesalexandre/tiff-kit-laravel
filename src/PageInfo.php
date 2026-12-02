<?php

namespace TiffKit\Laravel;

final readonly class PageInfo
{
    public function __construct(
        public int $index,
        public int $width,
        public int $height,
        public string $compression,
        public string $color,
    ) {}
}

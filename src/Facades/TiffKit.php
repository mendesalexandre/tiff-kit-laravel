<?php

namespace TiffKit\Laravel\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static string version()
 * @method static list<\TiffKit\Laravel\PageInfo> info(string $file)
 * @method static \TiffKit\Laravel\ConversionResult toPdf(string $file, string $outputDir, ?int $pdfaMode = null, ?float $dpi = null)
 * @method static list<\TiffKit\Laravel\ConversionResult> toPdfMany(array $files, string $outputDir, ?int $jobs = null, ?int $pdfaMode = null, ?float $dpi = null)
 * @method static \TiffKit\Laravel\ConversionResult toPng(string $file, string $outputDir, string $compression = 'fast')
 * @method static list<\TiffKit\Laravel\ConversionResult> toPngMany(array $files, string $outputDir, ?int $jobs = null, string $compression = 'fast')
 * @method static list<string> findTiffs(string $directory)
 *
 * @see \TiffKit\Laravel\TiffKit
 */
class TiffKit extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \TiffKit\Laravel\TiffKit::class;
    }
}

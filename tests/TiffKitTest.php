<?php

namespace TiffKit\Laravel\Tests;

use Orchestra\Testbench\TestCase;
use TiffKit\Laravel\ConversionResult;
use TiffKit\Laravel\Exceptions\TiffKitException;
use TiffKit\Laravel\Facades\TiffKit as Facade;
use TiffKit\Laravel\TiffKit;
use TiffKit\Laravel\TiffKitServiceProvider;

class TiffKitTest extends TestCase
{
    private string $tmp;

    protected function getPackageProviders($app): array
    {
        return [TiffKitServiceProvider::class];
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->tmp = sys_get_temp_dir().'/tiffkit-laravel-'.bin2hex(random_bytes(4));
        mkdir($this->tmp);
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob($this->tmp.'/*') ?: []);
        @rmdir($this->tmp);
        parent::tearDown();
    }

    private function fixture(): string
    {
        return __DIR__.'/fixtures/two-pages.tif';
    }

    private function real(): TiffKit
    {
        $bin = getenv('TIFFKIT_BIN');
        if (! $bin) {
            $this->markTestSkipped('Set TIFFKIT_BIN to the tiffkit binary to run integration tests.');
        }

        return new TiffKit(binary: $bin);
    }

    public function test_provider_binds_singleton_from_config(): void
    {
        config(['tiff-kit.binary' => '/x/tiffkit']);
        $this->assertInstanceOf(TiffKit::class, Facade::getFacadeRoot());
    }

    public function test_missing_binary_gives_clear_exception(): void
    {
        $this->expectException(TiffKitException::class);
        (new TiffKit(binary: '/nonexistent/tiffkit'))->version();
    }

    public function test_invalid_pdfa_mode_is_rejected_before_running(): void
    {
        $this->expectException(TiffKitException::class);
        $this->expectExceptionMessage('Invalid PDF/A mode 5');
        (new TiffKit(binary: '/nonexistent/tiffkit'))->toPdf('a.tif', $this->tmp, 5);
    }

    public function test_find_tiffs_is_case_insensitive_and_sorted(): void
    {
        foreach (['b.TIF', 'a.tif', 'c.TIFF', 'd.tiff', 'e.png', 'f.txt'] as $n) {
            touch($this->tmp.'/'.$n);
        }
        $names = array_map('basename', (new TiffKit)->findTiffs($this->tmp));
        $this->assertSame(['a.tif', 'b.TIF', 'c.TIFF', 'd.tiff'], $names);
    }

    public function test_info_reads_pages(): void
    {
        $pages = $this->real()->info($this->fixture());
        $this->assertCount(2, $pages);
        $this->assertSame('group4', $pages[0]->compression);
        $this->assertSame(16, $pages[0]->width);
    }

    public function test_to_pdf_produces_pdfa_file(): void
    {
        $r = $this->real()->toPdf($this->fixture(), $this->tmp);
        $this->assertInstanceOf(ConversionResult::class, $r);
        $this->assertSame(2, $r->pages);
        $this->assertFileExists($r->outputs[0]);
        $pdf = file_get_contents($r->outputs[0]);
        $this->assertStringStartsWith('%PDF-1.7', $pdf);
        $this->assertStringContainsString('<pdfaid:part>3</pdfaid:part>', $pdf);
    }

    public function test_to_pdf_plain_has_no_pdfa_marker(): void
    {
        $r = $this->real()->toPdf($this->fixture(), $this->tmp, 0);
        $this->assertStringNotContainsString('pdfaid', file_get_contents($r->outputs[0]));
    }

    public function test_to_png_writes_one_file_per_page(): void
    {
        $r = $this->real()->toPng($this->fixture(), $this->tmp);
        $this->assertCount(2, $r->outputs);
        $this->assertFileExists($r->outputs[1]);
    }

    public function test_corrupt_file_throws_and_leaves_no_pdf(): void
    {
        $bad = $this->tmp.'/bad.tif';
        file_put_contents($bad, 'not a tiff');
        try {
            $this->real()->toPdf($bad, $this->tmp.'/out');
            $this->fail('expected exception');
        } catch (TiffKitException $e) {
            $this->assertNotSame(0, $e->exitCode);
            $this->assertFileDoesNotExist($this->tmp.'/out/bad.pdf');
        }
        @array_map('unlink', glob($this->tmp.'/out/*') ?: []);
        @rmdir($this->tmp.'/out');
    }
}

<?php

namespace TiffKit\Laravel;

use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\Process;
use TiffKit\Laravel\Exceptions\TiffKitException;

class TiffKit
{
    public function __construct(
        private readonly string $binary = 'tiffkit',
        private readonly int $timeout = 600,
        private readonly int $pdfaMode = 3,
        private readonly float $defaultDpi = 300.0,
        private readonly int $jobs = 1,
    ) {}

    public function version(): string
    {
        return trim($this->run(['--version']));
    }

    /**
     * Reads the page list without decoding any image.
     *
     * @return list<PageInfo>
     */
    public function info(string $file): array
    {
        $data = json_decode($this->run(['info', $file, '--json']), true, flags: JSON_THROW_ON_ERROR);

        return array_map(fn (array $p) => new PageInfo($p['index'], $p['width'], $p['height'], $p['compression'], $p['color']), $data);
    }

    /**
     * Converts one TIFF to `{outputDir}/{basename}.pdf` (PDF/A by default).
     * Nothing is left under the final name if any page fails.
     *
     * @param  int|null  $pdfaMode  2, 3, or 0 for plain PDF 1.7; null uses the configured value
     */
    public function toPdf(string $file, string $outputDir, ?int $pdfaMode = null, ?float $dpi = null): ConversionResult
    {
        return $this->toPdfMany([$file], $outputDir, 1, $pdfaMode, $dpi)[0];
    }

    /**
     * @param  list<string>  $files
     * @return list<ConversionResult>
     */
    public function toPdfMany(array $files, string $outputDir, ?int $jobs = null, ?int $pdfaMode = null, ?float $dpi = null): array
    {
        $mode = $pdfaMode ?? $this->pdfaMode;
        $args = ['pdf', ...$files, '-o', $outputDir, '-j', (string) max(1, $jobs ?? $this->jobs),
            '--dpi', (string) ($dpi ?? $this->defaultDpi), '--json'];
        if ($mode === 0) {
            $args[] = '--no-pdfa';
        } elseif (in_array($mode, [2, 3], true)) {
            array_push($args, '--pdfa-mode', (string) $mode);
        } else {
            throw new TiffKitException("Invalid PDF/A mode {$mode} (use 2, 3 or 0).");
        }

        return $this->results($this->run($args), $files);
    }

    /**
     * Converts one TIFF to `{outputDir}/{basename}-0001.png`, one grayscale PNG per page.
     *
     * @param  'fast'|'default'|'best'  $compression
     */
    public function toPng(string $file, string $outputDir, string $compression = 'fast'): ConversionResult
    {
        return $this->toPngMany([$file], $outputDir, 1, $compression)[0];
    }

    /**
     * @param  list<string>  $files
     * @return list<ConversionResult>
     */
    public function toPngMany(array $files, string $outputDir, ?int $jobs = null, string $compression = 'fast'): array
    {
        $args = ['png', ...$files, '-o', $outputDir, '-j', (string) max(1, $jobs ?? $this->jobs),
            '--compression', $compression, '--json'];

        return $this->results($this->run($args), $files);
    }

    /**
     * TIFF files directly inside a directory, any case (.tif .TIF .tiff .TIFF), sorted by name.
     *
     * @return list<string>
     */
    public function findTiffs(string $directory): array
    {
        $found = [];
        foreach (new \DirectoryIterator($directory) as $item) {
            if ($item->isFile() && in_array(strtolower($item->getExtension()), ['tif', 'tiff'], true)) {
                $found[] = $item->getPathname();
            }
        }
        sort($found, SORT_NATURAL);

        return $found;
    }

    /** @return list<ConversionResult> in the same order as $files */
    private function results(string $stdout, array $files): array
    {
        $byFile = [];
        foreach (array_filter(explode("\n", $stdout)) as $line) {
            $r = json_decode($line, true, flags: JSON_THROW_ON_ERROR);
            $byFile[$r['file']] = new ConversionResult($r['file'], $r['pages'], $r['outputs'] ?? [$r['output']]);
        }
        $ordered = [];
        foreach ($files as $f) {
            $ordered[] = $byFile[$f] ?? throw new TiffKitException("tiffkit produced no result for {$f}");
        }

        return $ordered;
    }

    /** @param list<string> $args */
    private function run(array $args): string
    {
        $process = new Process([$this->binary, ...$args]);
        $process->setTimeout($this->timeout > 0 ? $this->timeout : null);

        try {
            $process->run();
        } catch (ProcessTimedOutException) {
            throw new TiffKitException("tiffkit timed out after {$this->timeout}s", null, $process->getErrorOutput());
        } catch (\Throwable $e) {
            throw new TiffKitException('Could not run tiffkit: '.$e->getMessage());
        }

        if ($process->getExitCode() === 127) {
            throw new TiffKitException("tiffkit binary not found at '{$this->binary}'", 127);
        }
        if (! $process->isSuccessful()) {
            $err = trim($process->getErrorOutput());
            throw new TiffKitException("tiffkit failed (exit {$process->getExitCode()}): {$err}", $process->getExitCode(), $err);
        }

        return $process->getOutput();
    }
}

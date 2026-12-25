<?php

namespace Spatie\LaravelPdf;

use Closure;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use PHPUnit\Framework\Assert;
use Spatie\Browsershot\Browsershot;
use Spatie\LaravelPdf\Support\DummyPdf;

class FakePdfBuilder extends PdfBuilder
{
    /** @var array<int, PdfBuilder> */
    protected array $respondedWithPdf = [];

    /** @var array<int, PdfBuilder> */
    protected array $savedPdfs = [];

    /** @var array<int, array{pdf: PdfBuilder, path: string}> */
    protected array $queuedPdfs = [];

    /** @var array<int, PdfBuilder> */
    protected array $generatedPdfs = [];

    public function save(string $path): self
    {
        $this->getHtml();

        $this->savedPdfs[] = [
            'pdf' => clone $this,
            'path' => $path,
        ];

        return $this;
    }

    public function toResponse($request): Response
    {
        if (! $this->hasHeader('Content-Disposition')) {
            $this->inline($this->downloadName);
        }

        $this->respondedWithPdf[] = clone $this;

        return new Response(DummyPdf::content(), 200, $this->responseHeaders);
    }

    public function generatePdfContent(): string
    {
        $this->getHtml();

        $this->generatedPdfs[] = clone $this;

        return DummyPdf::content();
    }

    public function assertViewIs(string $viewName): void
    {
        foreach ($this->recordedPdfs() as $recordedPdf) {
            if ($recordedPdf->viewName === $viewName) {
                $this->markAssertionPassed();

                return;
            }
        }

        Assert::fail("Did not save a PDF that uses view `{$viewName}`");
    }

    public function assertViewHas(string $key, $value = null): void
    {
        if ($value === null) {
            foreach ($this->recordedPdfs() as $recordedPdf) {
                if (array_key_exists($key, $recordedPdf->viewData)) {
                    $this->markAssertionPassed();

                    return;
                }
            }

            Assert::fail("Did not save a PDF that has view data `{$key}`");
        }

        foreach ($this->recordedPdfs() as $recordedPdf) {
            if (! array_key_exists($key, $recordedPdf->viewData)) {
                continue;
            }

            if ($recordedPdf->viewData[$key] === $value) {
                $this->markAssertionPassed();

                return;
            }
        }

        Assert::fail("Did not save a PDF that has view data `{$key}` with value `{$value}`");
    }

    public function assertSaved(string|callable $path): void
    {
        if (is_string($path)) {
            foreach ($this->savedPdfs as $savedPdf) {
                if ($savedPdf['path'] === $path) {
                    $this->markAssertionPassed();

                    return;
                }
            }

            Assert::fail("Did not save a PDF to `{$path}`");
        }

        $callable = $path;
        foreach ($this->savedPdfs as $savedPdf) {
            $result = $callable($savedPdf['pdf'], $savedPdf['path']);

            if ($result === true) {
                $this->markAssertionPassed();

                return;
            }
        }

        Assert::fail('Did not save a PDF that matched the expectations');
    }

    public function assertSee(string|array $text): void
    {
        $recordedPdfs = $this->recordedPdfs();

        Assert::assertNotEmpty($recordedPdfs, 'No PDF was generated and saved');

        $strings = Arr::wrap($text);

        foreach ($strings as $string) {
            foreach ($recordedPdfs as $recordedPdf) {
                Assert::assertStringContainsString((string) $string, $recordedPdf->html);
            }
        }
    }

    public function assertDontSee(string|array $text): void
    {
        $recordedPdfs = $this->recordedPdfs();

        Assert::assertNotEmpty($recordedPdfs, 'No PDF was generated and saved');

        $strings = Arr::wrap($text);

        foreach ($strings as $string) {
            foreach ($recordedPdfs as $recordedPdf) {
                Assert::assertStringNotContainsString((string) $string, $recordedPdf->html);
            }
        }
    }

    public function assertBrowsershot(Closure $expectations): void
    {
        $recordedPdfs = [
            ...$this->recordedPdfs(),
            ...$this->respondedWithPdf,
        ];

        Assert::assertNotEmpty($recordedPdfs, 'No PDF was generated');

        foreach ($recordedPdfs as $pdf) {
            $browsershot = Browsershot::html($pdf->html);

            if ($callback = $pdf->getCustomizeBrowsershotCallback()) {
                $callback($browsershot);
            }

            if ($expectations($browsershot) === true) {
                $this->markAssertionPassed();

                return;
            }
        }

        Assert::fail('Did not configure Browsershot in the expected way');
    }

    public function assertRespondedWithPdf(Closure $expectations): void
    {
        Assert::assertNotEmpty($this->respondedWithPdf, 'No PDF was generated and returned as a response');

        foreach ($this->respondedWithPdf as $pdf) {
            $result = $expectations($pdf);

            if ($result === true) {
                $this->markAssertionPassed();

                return;
            }
        }

        Assert::fail('Did not respond with a PDF that matched the expectations');
    }

    public function saveQueued(string $path, ?string $connection = null, ?string $queue = null): FakeQueuedPdfResponse
    {
        $this->getHtml();

        $this->queuedPdfs[] = [
            'pdf' => clone $this,
            'path' => $path,
        ];

        return new FakeQueuedPdfResponse;
    }

    public function assertQueued(string|callable $path): void
    {
        if (is_string($path)) {
            foreach ($this->queuedPdfs as $queuedPdf) {
                if ($queuedPdf['path'] === $path) {
                    $this->markAssertionPassed();

                    return;
                }
            }

            Assert::fail("Did not queue a PDF to `{$path}`");
        }

        $callable = $path;
        foreach ($this->queuedPdfs as $queuedPdf) {
            $result = $callable($queuedPdf['pdf'], $queuedPdf['path']);

            if ($result === true) {
                $this->markAssertionPassed();

                return;
            }
        }

        Assert::fail('Did not queue a PDF that matched the expectations');
    }

    public function assertNotQueued(string|callable|null $path = null): void
    {
        if ($path === null) {
            Assert::assertEmpty($this->queuedPdfs, 'A PDF was queued unexpectedly');

            $this->markAssertionPassed();

            return;
        }

        if (is_string($path)) {
            foreach ($this->queuedPdfs as $queuedPdf) {
                if ($queuedPdf['path'] === $path) {
                    Assert::fail("A PDF was queued to `{$path}` unexpectedly");
                }
            }

            $this->markAssertionPassed();

            return;
        }

        $callable = $path;
        foreach ($this->queuedPdfs as $queuedPdf) {
            $result = $callable($queuedPdf['pdf'], $queuedPdf['path']);

            if ($result === true) {
                Assert::fail('A queued PDF matched the expectations unexpectedly');
            }
        }

        $this->markAssertionPassed();
    }

    /** @return array<int, PdfBuilder> */
    protected function recordedPdfs(): array
    {
        return [
            ...array_column($this->savedPdfs, 'pdf'),
            ...$this->generatedPdfs,
        ];
    }

    protected function markAssertionPassed(): void
    {
        Assert::assertTrue(true);
    }
}

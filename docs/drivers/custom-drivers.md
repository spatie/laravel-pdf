---
title: Custom drivers
weight: 7
---

You can create your own PDF generation driver by implementing the `PdfDriver` interface. This allows you to integrate any PDF generation service or library.

## Creating a driver

A driver must implement the `Spatie\LaravelPdf\Drivers\PdfDriver` interface:

```php
namespace App\Pdf\Drivers;

use Spatie\LaravelPdf\Drivers\PdfDriver;
use Spatie\LaravelPdf\PdfOptions;

class WeasyPrintDriver implements PdfDriver
{
    public function __construct(protected array $config = [])
    {
    }

    public function generatePdf(
        string $html,
        ?string $headerHtml,
        ?string $footerHtml,
        PdfOptions $options,
    ): string {
        // Generate and return the PDF content as a string
    }

    public function savePdf(
        string $html,
        ?string $headerHtml,
        ?string $footerHtml,
        PdfOptions $options,
        string $path,
    ): void {
        // Generate the PDF and save it to the given path
    }
}
```

The `PdfOptions` object provides access to the formatting options set on the builder:

- `$options->format` — paper format like `A4`, `Letter`, etc. (or `null`)
- `$options->paperSize` — array with `width`, `height`, and `unit` keys (or `null`)
- `$options->margins` — array with `top`, `right`, `bottom`, `left`, and `unit` keys (or `null`)
- `$options->orientation` — `landscape` or `portrait` (or `null`)

## Registering a driver

Register your driver as a singleton in a service provider:

```php
namespace App\Providers;

use App\Pdf\Drivers\WeasyPrintDriver;
use Illuminate\Support\ServiceProvider;

class PdfServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton('laravel-pdf.driver.weasyprint', function () {
            return new WeasyPrintDriver(config('laravel-pdf.weasyprint', []));
        });
    }
}
```

## Using the driver

Once registered, you can use the driver on a per-PDF basis:

```php
use Spatie\LaravelPdf\Facades\Pdf;

Pdf::view('pdfs.invoice', ['invoice' => $invoice])
    ->driver('weasyprint')
    ->save('invoice.pdf');
```

To make it the default driver, bind it to the `PdfDriver` interface in your service provider:

```php
use App\Pdf\Drivers\WeasyPrintDriver;
use Spatie\LaravelPdf\Drivers\PdfDriver;

$this->app->singleton(PdfDriver::class, function () {
    return new WeasyPrintDriver(config('laravel-pdf.weasyprint', []));
});
```

## Community drivers

The following custom drivers are maintained by the community and are not officially supported by Spatie:

- [`bladepdf/spatie-laravel-pdf-driver`](https://github.com/bladepdf/spatie-laravel-pdf-driver): renders PDFs using BladePDF's managed Chromium API. A BladePDF account and API key are required.
- [`nforst/fagus`](https://github.com/nforst/fagus): renders PDFs with a native engine written in Rust, without a browser. Install it with `composer require nforst/fagus`, then set `LARAVEL_PDF_DRIVER=fagus` or call `driver('fagus')`. Requires PHP 8.3 and Laravel 13. See [its laravel-pdf docs](https://github.com/nforst/fagus/blob/main/docs/laravel.md#use-fagus-with-spatielaravel-pdf).
- [`fullbleed-engine/fullbleed`](https://github.com/fullbleed-engine/fullbleed-php) renders trusted Blade views locally with the Fullbleed Print executable. On PHP 8.2+ with Laravel 12 or 13, [install the driver](https://docs.fullbleed.dev/guides/php-pdf/#queue-a-blade-view) and call `driver('fullbleed')`.

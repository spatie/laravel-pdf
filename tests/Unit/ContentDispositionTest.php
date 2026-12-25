<?php

use Spatie\LaravelPdf\Facades\Pdf;

beforeEach(function () {
    Pdf::fake();
});

it('uses an rfc 6266 compliant filename for inline pdfs', function (string $filename, string $expectedDisposition) {
    $response = Pdf::view('test')->inline($filename)->toResponse(request());

    expect($response->headers->get('Content-Type'))->toBe('application/pdf')
        ->and($response->headers->get('Content-Disposition'))->toBe($expectedDisposition);
})->with([
    'ascii filename' => [
        'my-custom-name.pdf',
        'inline; filename=my-custom-name.pdf',
    ],
    'ascii filename without extension' => [
        'my-custom-name',
        'inline; filename=my-custom-name.pdf',
    ],
    'cyrillic filename' => [
        'Инвентаризация-3.pdf',
        "inline; filename=Inventarizaciia-3.pdf; filename*=utf-8''".rawurlencode('Инвентаризация-3.pdf'),
    ],
    'filename without ascii transliteration' => [
        '日本語.pdf',
        "inline; filename=file.pdf; filename*=utf-8''".rawurlencode('日本語.pdf'),
    ],
    'filename with percent sign' => [
        '100% discount.pdf',
        "inline; filename=\"100 discount.pdf\"; filename*=utf-8''".rawurlencode('100% discount.pdf'),
    ],
    'filename with quotes' => [
        'my "quoted" file.pdf',
        'inline; filename="my \\"quoted\\" file.pdf"',
    ],
]);

it('uses an rfc 6266 compliant filename for downloaded pdfs', function () {
    $filename = 'Инвентаризация-3.pdf';

    $response = Pdf::view('test')->download($filename)->toResponse(request());

    expect($response->headers->get('Content-Type'))->toBe('application/pdf')
        ->and($response->headers->get('Content-Disposition'))->toBe(
            "attachment; filename=Inventarizaciia-3.pdf; filename*=utf-8''".rawurlencode($filename),
        );
});

it('returns the fake pdf content and headers from a response', function () {
    $response = Pdf::view('test')->inline('document.pdf')->toResponse(request());

    expect($response->getStatusCode())->toBe(200)
        ->and($response->headers->get('Content-Type'))->toBe('application/pdf')
        ->and($response->headers->get('Content-Disposition'))->toBe('inline; filename=document.pdf')
        ->and($response->getContent())->toStartWith('%PDF-');
});

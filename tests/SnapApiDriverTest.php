<?php

namespace SnapApi\LaravelPdf\Tests;

use PHPUnit\Framework\TestCase;
use RuntimeException;
use SnapApi\LaravelPdf\SnapApiDriver;
use Spatie\LaravelPdf\PdfOptions;

class SnapApiDriverTest extends TestCase
{
    private function makeDriver(array $config = []): SnapApiDriver
    {
        return new class(array_merge([
            'api_key'  => 'sk_test_abc123',
            'base_url' => 'https://api.snapapi.pics',
            'timeout'  => 30,
        ], $config)) extends SnapApiDriver {
            // Override request() so tests don't hit the network
            public ?string $fakeResponse = null;
            public ?int    $fakeHttpCode = null;
            public ?string $fakeCurlError = null;

            protected function request(array $payload): string
            {
                if ($this->fakeCurlError) {
                    throw new RuntimeException("SnapAPI request failed: {$this->fakeCurlError}");
                }
                if ($this->fakeHttpCode && $this->fakeHttpCode !== 200) {
                    throw new RuntimeException("SnapAPI returned HTTP {$this->fakeHttpCode}.");
                }
                return $this->fakeResponse ?? '%PDF-1.4 fake';
            }
        };
    }

    public function test_generate_pdf_returns_binary_string(): void
    {
        $driver = $this->makeDriver();
        $driver->fakeResponse = '%PDF-1.4 binary content';

        $options = new PdfOptions();
        $result  = $driver->generatePdf('<h1>Hello</h1>', null, null, $options);

        $this->assertIsString($result);
        $this->assertStringStartsWith('%PDF', $result);
    }

    public function test_save_pdf_writes_file(): void
    {
        $driver = $this->makeDriver();
        $driver->fakeResponse = '%PDF-1.4 binary content';

        $options = new PdfOptions();
        $path    = sys_get_temp_dir() . '/snapapi-test-' . uniqid() . '.pdf';

        $driver->savePdf('<h1>Invoice</h1>', null, null, $options, $path);

        $this->assertFileExists($path);
        $this->assertStringStartsWith('%PDF', file_get_contents($path));

        unlink($path);
    }

    public function test_throws_when_api_key_is_empty(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageMatches('/SNAPAPI_KEY/');

        $driver  = new SnapApiDriver(['api_key' => '', 'base_url' => 'https://api.snapapi.pics']);
        $options = new PdfOptions();
        $driver->generatePdf('<h1>Test</h1>', null, null, $options);
    }

    public function test_throws_on_api_error_response(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageMatches('/HTTP 500/');

        $driver = $this->makeDriver();
        $driver->fakeHttpCode = 500;

        $options = new PdfOptions();
        $driver->generatePdf('<h1>Test</h1>', null, null, $options);
    }

    public function test_throws_on_curl_error(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageMatches('/request failed/');

        $driver = $this->makeDriver();
        $driver->fakeCurlError = 'Could not resolve host';

        $options = new PdfOptions();
        $driver->generatePdf('<h1>Test</h1>', null, null, $options);
    }

    public function test_payload_includes_format_when_set(): void
    {
        $driver  = $this->makeDriver();
        $options = new PdfOptions();

        // Access buildPayload via reflection
        $ref    = new \ReflectionMethod($driver, 'buildPayload');
        $ref->setAccessible(true);

        // Set format on options (mock it)
        $options->format = 'Letter';
        $payload = $ref->invoke($driver, '<p>Test</p>', null, null, $options);

        $this->assertArrayHasKey('format', $payload);
        $this->assertSame('Letter', $payload['format']);
    }
}

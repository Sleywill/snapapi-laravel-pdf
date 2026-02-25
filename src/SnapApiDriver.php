<?php

namespace SnapApi\LaravelPdf;

use RuntimeException;
use Spatie\LaravelPdf\Drivers\PdfDriver;
use Spatie\LaravelPdf\PdfOptions;

class SnapApiDriver implements PdfDriver
{
    protected string $apiKey;
    protected string $baseUrl;
    protected int $timeout;

    public function __construct(protected array $config = [])
    {
        $this->apiKey  = $config['api_key']  ?? '';
        $this->baseUrl = rtrim($config['base_url'] ?? 'https://api.snapapi.pics', '/');
        $this->timeout = (int) ($config['timeout'] ?? 60);
    }

    /**
     * Generate a PDF and return the binary content as a string.
     */
    public function generatePdf(
        string $html,
        ?string $headerHtml,
        ?string $footerHtml,
        PdfOptions $options,
    ): string {
        $payload = $this->buildPayload($html, $headerHtml, $footerHtml, $options);

        return $this->request($payload);
    }

    /**
     * Generate a PDF and save it to the given path.
     */
    public function savePdf(
        string $html,
        ?string $headerHtml,
        ?string $footerHtml,
        PdfOptions $options,
        string $path,
    ): void {
        $content = $this->generatePdf($html, $headerHtml, $footerHtml, $options);

        $dir = dirname($path);
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        file_put_contents($path, $content);
    }

    /**
     * Build the JSON payload for the SnapAPI /v1/pdf endpoint.
     */
    protected function buildPayload(
        string $html,
        ?string $headerHtml,
        ?string $footerHtml,
        PdfOptions $options,
    ): array {
        $payload = ['html' => $html];

        // Paper format (A4, Letter, Legal, etc.)
        if ($options->format) {
            $payload['format'] = $options->format;
        }

        // Orientation
        if (isset($options->orientation) && strtolower((string) $options->orientation) === 'landscape') {
            $payload['landscape'] = true;
        }

        // Custom width/height override format
        if ($options->width) {
            $payload['width'] = $this->normalizeUnit($options->width);
        }
        if ($options->height) {
            $payload['height'] = $this->normalizeUnit($options->height);
        }

        // Margins
        if ($options->margin) {
            $payload['margin_top']    = $this->normalizeUnit($options->margin->top    ?? '0');
            $payload['margin_right']  = $this->normalizeUnit($options->margin->right  ?? '0');
            $payload['margin_bottom'] = $this->normalizeUnit($options->margin->bottom ?? '0');
            $payload['margin_left']   = $this->normalizeUnit($options->margin->left   ?? '0');
        }

        // Header / footer HTML
        if ($headerHtml) {
            $payload['header_html'] = $headerHtml;
        }
        if ($footerHtml) {
            $payload['footer_html'] = $footerHtml;
        }

        return $payload;
    }

    /**
     * Ensure a dimension value has a unit (default: mm).
     */
    protected function normalizeUnit(mixed $value): string
    {
        $str = (string) $value;

        // If it's already a string with a unit, leave it
        if (preg_match('/\d+(px|mm|cm|in|pt|pc)$/', $str)) {
            return $str;
        }

        // Numeric only → append mm
        return is_numeric($str) ? $str . 'mm' : $str;
    }

    /**
     * Make the HTTP POST request to SnapAPI.
     */
    protected function request(array $payload): string
    {
        if (empty($this->apiKey)) {
            throw new RuntimeException(
                'SnapAPI key is not configured. Set SNAPAPI_KEY in your .env file. ' .
                'Get a free key at https://snapapi.pics'
            );
        }

        $url  = $this->baseUrl . '/v1/pdf';
        $json = json_encode($payload);

        $ch = curl_init($url);

        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $json,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => $this->timeout,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'X-API-Key: ' . $this->apiKey,
                'User-Agent: snapapi-laravel-pdf/1.0',
            ],
        ]);

        $body     = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr  = curl_error($ch);
        curl_close($ch);

        if ($curlErr) {
            throw new RuntimeException("SnapAPI request failed: {$curlErr}");
        }

        if ($httpCode === 401 || $httpCode === 403) {
            throw new RuntimeException(
                "SnapAPI authentication failed (HTTP {$httpCode}). " .
                'Check your SNAPAPI_KEY at https://snapapi.pics/dashboard'
            );
        }

        if ($httpCode !== 200) {
            $detail = is_string($body) ? substr($body, 0, 200) : '';
            throw new RuntimeException(
                "SnapAPI returned HTTP {$httpCode}. Response: {$detail}"
            );
        }

        return (string) $body;
    }
}

<?php
declare(strict_types=1);

namespace JLJLab\Treasury;

/**
 * JLJ Treasury — Zero-Dependency PHP 8+ Client (v1.1.0)
 * Compatible with Laravel, Symfony, WooCommerce, PrestaShop & standalone PHP 8.1+.
 * Operated by JLJ Lab — Zero bank payload retention.
 */
class JLJTreasuryClient
{
    private string $baseUrl;
    private ?string $apiKey;
    private bool $sandboxDemo;

    public function __construct(
        ?string $apiKey = null,
        string $baseUrl = 'https://treasury-api.specgrid-api.workers.dev',
        ?bool $sandboxDemo = null
    ) {
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->apiKey = $apiKey;
        $this->sandboxDemo = $sandboxDemo ?? ($apiKey === null || $apiKey === '');
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    private function post(string $route, array $payload): array
    {
        $headers = [
            'Content-Type: application/json',
            'User-Agent: jlj-treasury-php/1.1.0',
        ];
        if ($this->apiKey !== null && $this->apiKey !== '') {
            $headers[] = 'Authorization: Bearer ' . $this->apiKey;
        } elseif ($this->sandboxDemo) {
            $headers[] = 'X-JLJ-Sandbox: demo';
        }

        $ch = curl_init($this->baseUrl . $route);
        if ($ch === false) {
            throw new \RuntimeException('Failed to initialize cURL');
        }
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_THROW_ON_ERROR),
            CURLOPT_TIMEOUT => 20,
        ]);

        $raw = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);

        if ($raw === false) {
            throw new \RuntimeException('JLJ Treasury cURL error: ' . $err);
        }

        /** @var array<string, mixed> $decoded */
        $decoded = json_decode((string) $raw, true, 512, JSON_THROW_ON_ERROR);
        if ($status < 200 || $status >= 300) {
            $msg = is_string($decoded['error'] ?? null) ? $decoded['error'] : (string) $raw;
            throw new \RuntimeException("JLJ Treasury HTTP {$status}: {$msg}");
        }
        return $decoded;
    }

    /** @return array<string, mixed> */
    public function parseNorma43(string $content): array
    {
        return $this->post('/api/v1/norma43/parse', ['content' => $content]);
    }

    /** @return array<string, mixed> */
    public function validateCreditorId(string $creditorId): array
    {
        return $this->post('/api/v1/sepa/creditor-id', ['mode' => 'validate', 'creditorId' => $creditorId]);
    }

    /** @return array<string, mixed> */
    public function generateCreditorId(string $countryCode, string $nationalId, string $businessCode = '000'): array
    {
        return $this->post('/api/v1/sepa/creditor-id', [
            'mode' => 'generate',
            'countryCode' => $countryCode,
            'nationalId' => $nationalId,
            'businessCode' => $businessCode,
        ]);
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function generatePain001(array $payload): array
    {
        return $this->post('/api/v1/sepa/pain001', $payload);
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function generatePain008(array $payload): array
    {
        return $this->post('/api/v1/sepa/pain008', $payload);
    }

    /** @return array<string, mixed> */
    public function parseCamt053(string $xml): array
    {
        return $this->post('/api/v1/camt053/parse', ['xml' => $xml]);
    }

    /**
     * @param array<int, array<string, mixed>> $movements
     * @param array<int, array<string, mixed>> $openInvoices
     * @return array<string, mixed>
     */
    public function reconcileInvoices(array $movements, array $openInvoices, int $toleranceCents = 0, int $minConfidenceScore = 50): array
    {
        return $this->post('/api/v1/reconcile', [
            'movements' => $movements,
            'openInvoices' => $openInvoices,
            'toleranceCents' => $toleranceCents,
            'minConfidenceScore' => $minConfidenceScore,
        ]);
    }
}

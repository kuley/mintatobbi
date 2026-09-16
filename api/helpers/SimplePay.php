<?php
// SimplePay v2 API integráció
// Dokumentáció: https://simplepay.hu/fejlesztoknek/

class SimplePay {
    private string $merchantId;
    private string $secretKey;
    private bool $sandbox;

    private const LIVE_URL    = 'https://secure.simplepay.hu/payment/v2/';
    private const SANDBOX_URL = 'https://sandbox.simplepay.hu/payment/v2/';

    public function __construct(string $merchantId, string $secretKey, bool $sandbox = false) {
        $this->merchantId = $merchantId;
        $this->secretKey  = $secretKey;
        $this->sandbox    = $sandbox;
    }

    private function baseUrl(): string {
        return $this->sandbox ? self::SANDBOX_URL : self::LIVE_URL;
    }

    private function sign(string $body): string {
        return base64_encode(hash_hmac('sha384', $body, $this->secretKey, true));
    }

    private function post(string $endpoint, array $data): array {
        $body = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $sig  = $this->sign($body);

        $ctx = stream_context_create(['http' => [
            'method'  => 'POST',
            'header'  => implode("\r\n", [
                'Content-Type: application/json',
                'Accept: application/json',
                'Signature: ' . $sig,
            ]),
            'content' => $body,
            'timeout' => 30,
        ]]);

        $raw = @file_get_contents($this->baseUrl() . $endpoint, false, $ctx);
        if ($raw === false) throw new RuntimeException('SimplePay kapcsolati hiba');

        $resp = json_decode($raw, true);
        if (!is_array($resp)) throw new RuntimeException('SimplePay érvénytelen válasz');

        // Aláírás ellenőrzés
        $respHeaders = $http_response_header ?? [];
        foreach ($respHeaders as $h) {
            if (stripos($h, 'Signature:') === 0) {
                $serverSig = trim(substr($h, 10));
                if (!hash_equals($this->sign($raw), $serverSig)) {
                    throw new RuntimeException('SimplePay aláírás érvénytelen');
                }
                break;
            }
        }

        return $resp;
    }

    public function startPayment(array $params): array {
        $siteUrl  = defined('SITE_URL') ? SITE_URL : 'https://www.mintatobbiember.hu';
        $orderRef = $params['order_ref'] ?? ('MTE-' . date('YmdHis') . '-' . rand(1000, 9999));

        $payload = [
            'salt'          => bin2hex(random_bytes(16)),
            'merchant'      => $this->merchantId,
            'orderRef'      => $orderRef,
            'currency'      => 'HUF',
            'customerEmail' => $params['email'],
            'language'      => 'HU',
            'sdkVersion'    => 'PHP_MTE_1.0',
            'methods'       => ['CARD'],
            'total'         => (int)$params['amount'],
            'timeout'       => date('c', strtotime('+30 minutes')),
            'url'           => $siteUrl . '/tamogatas/visszaigazolas/',
            'invoice'       => [
                'name'    => $params['name'],
                'country' => 'hu',
                'city'    => $params['city'] ?? 'Budapest',
                'zip'     => $params['zip'] ?? '1000',
                'address' => $params['address'] ?? '-',
            ],
        ];

        if (!empty($params['recurring'])) {
            $payload['recurring'] = [
                'times'     => 0,
                'until'     => date('c', strtotime('+5 years')),
                'maxAmount' => (int)$params['amount'] * 2,
            ];
        }

        $resp = $this->post('start', $payload);
        $resp['_order_ref'] = $orderRef;
        return $resp;
    }

    public function verifyReturn(array $get): array {
        $r     = $get['r'] ?? '';
        $s     = $get['s'] ?? '';
        $raw   = base64_decode($r);
        $data  = json_decode($raw, true) ?: [];

        $valid = hash_equals(
            base64_encode(hash_hmac('sha384', $raw, $this->secretKey, true)),
            $s
        );

        $data['_valid_signature'] = $valid;
        return $data;
    }

    public function verifyIpn(string $body, string $signature): bool {
        return hash_equals($this->sign($body), $signature);
    }
}

<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class ApiPeruClient
{
    /**
     * @return array<string, mixed>
     */
    public function lookupDni(string $dni): array
    {
        return $this->post('/dni', ['dni' => $dni]);
    }

    /**
     * @return array<string, mixed>
     */
    public function lookupRuc(string $ruc): array
    {
        return $this->post('/ruc', ['ruc' => $ruc]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function lookupRucEstablishments(string $ruc): array
    {
        return $this->postList('/ruc/establecimientos', $ruc);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function lookupRucRepresentatives(string $ruc): array
    {
        return $this->postList('/ruc/representantes', $ruc);
    }

    /**
     * @return array{currency: string, requested_date: string, date: string, buy: string, sell: string}
     */
    public function lookupExchangeRate(string $date): array
    {
        $data = $this->post('/tipo_de_cambio', ['fecha' => $date]);
        $currency = $data['moneda'] ?? null;
        $requestedDate = $data['fecha_busqueda'] ?? $date;

        if (! is_string($currency) || strtoupper($currency) !== 'USD') {
            throw new ApiPeruException('API Perú devolvió una moneda no reconocida.');
        }

        return [
            'currency' => strtoupper($currency),
            'requested_date' => is_string($requestedDate) ? $requestedDate : $date,
            'date' => is_string($data['fecha_sunat'] ?? null)
                ? $data['fecha_sunat']
                : (is_string($data['date'] ?? null) ? $data['date'] : $date),
            'buy' => $this->getRate($data, 'compra', 'purchase'),
            'sell' => $this->getRate($data, 'venta', 'sale'),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function getRate(array $data, string $field, string $alias): string
    {
        $rate = $data[$field] ?? $data[$alias] ?? null;

        if (! is_numeric($rate) || (float) $rate <= 0) {
            throw new ApiPeruException('API Perú devolvió un tipo de cambio inválido. Intenta nuevamente.');
        }

        return (string) $rate;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function postList(string $endpoint, string $ruc): array
    {
        $data = $this->post($endpoint, ['ruc' => $ruc]);

        if (! array_is_list($data)) {
            throw new ApiPeruException('API Perú devolvió una lista con un formato inesperado.');
        }

        foreach ($data as $item) {
            if (! is_array($item) || array_is_list($item)) {
                throw new ApiPeruException('API Perú devolvió una lista con un formato inesperado.');
            }
        }

        return $data;
    }

    /**
     * @param  array<string, string>  $payload
     * @return array<mixed>
     */
    private function post(string $endpoint, array $payload): array
    {
        $apiKey = config('services.apiperu.key');

        if (! is_string($apiKey) || trim($apiKey) === '') {
            throw new ApiPeruException('Configura APIPERU_API_KEY en el archivo .env para usar las consultas.');
        }

        try {
            $response = Http::baseUrl(config('services.apiperu.base_url'))
                ->withToken($apiKey)
                ->asJson()
                ->acceptJson()
                ->connectTimeout(3)
                ->timeout(10)
                ->post($endpoint, $payload);
        } catch (ConnectionException $exception) {
            throw new ApiPeruException(
                'No se pudo conectar con API Perú. Verifica tu conexión e inténtalo nuevamente.',
                previous: $exception,
            );
        }

        if ($response->status() === 401 || $response->status() === 403) {
            throw new ApiPeruException('API Perú rechazó la autenticación. Revisa la clave API y el acceso de tu plan.');
        }

        if ($response->status() === 404) {
            throw new ApiPeruException('API Perú devolvió 404: el dato puede no existir o la clave/plan no tener acceso. Revisa la consulta y las credenciales.');
        }

        if ($response->status() === 429) {
            throw new ApiPeruException('API Perú indicó que se alcanzó el límite de consultas de tu plan.');
        }

        if (! $response->successful()) {
            throw new ApiPeruException("API Perú respondió con un error HTTP {$response->status()}. Intenta nuevamente.");
        }

        $body = $response->json();

        if (! is_array($body)) {
            throw new ApiPeruException('API Perú devolvió una respuesta que no es JSON válido.');
        }

        if (($body['success'] ?? false) !== true) {
            $message = $body['message'] ?? null;

            throw new ApiPeruException(is_string($message) && trim($message) !== ''
                ? $message
                : 'API Perú no pudo completar la consulta.');
        }

        $data = $body['data'] ?? null;

        if (! is_array($data)) {
            throw new ApiPeruException('API Perú devolvió datos con un formato inesperado.');
        }

        return $data;
    }
}

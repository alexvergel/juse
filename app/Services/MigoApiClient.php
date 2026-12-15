<?php

namespace App\Services;

use App\Exceptions\MigoApiException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class MigoApiClient
{
    /**
     * @return array<string, mixed>
     */
    public function lookupRuc(string $ruc): array
    {
        $data = $this->post('/ruc', ['ruc' => $ruc]);

        return [
            'ruc' => $this->stringValue($data['ruc'] ?? null),
            'nombre_o_razon_social' => $this->stringValue($data['nombre_o_razon_social'] ?? null),
            'estado' => $this->stringValue($data['estado_del_contribuyente'] ?? null),
            'condicion' => $this->stringValue($data['condicion_de_domicilio'] ?? null),
            'direccion' => $this->stringValue($data['direccion'] ?? null),
            'direccion_completa' => $this->stringValue($data['direccion'] ?? null),
            'departamento' => $this->stringValue($data['departamento'] ?? null),
            'provincia' => $this->stringValue($data['provincia'] ?? null),
            'distrito' => $this->stringValue($data['distrito'] ?? null),
            'ubigeo_sunat' => $this->stringValue($data['ubigeo'] ?? null),
            'ubigeo' => $this->stringValue($data['ubigeo'] ?? null),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function lookupRucActivities(string $ruc): array
    {
        return $this->get('/ruc/actividad/'.$ruc);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function lookupRucRepresentatives(string $ruc): array
    {
        $representatives = $this->postList('/ruc/representantes-legales', ['ruc' => $ruc]);

        return array_map(
            fn (array $representative): array => [
                'tipo_de_documento' => $this->stringValue($representative['documento'] ?? null),
                'numero_de_documento' => $this->stringValue($representative['dni'] ?? null),
                'nombre' => $this->stringValue($representative['nombre'] ?? null),
                'cargo' => $this->stringValue($representative['cargo'] ?? null),
                'fecha_desde' => $this->stringValue($representative['fecha'] ?? null),
            ],
            $representatives,
        );
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function post(string $endpoint, array $payload): array
    {
        $apiKey = $this->apiKey();

        try {
            $response = Http::baseUrl(config('services.migo.base_url'))
                ->acceptJson()
                ->post($endpoint, [
                    'token' => $apiKey,
                    ...$payload,
                ]);
        } catch (ConnectionException $exception) {
            throw new MigoApiException(
                'No se pudo conectar con MIGO. Verifica tu conexión e inténtalo nuevamente.',
                previous: $exception,
            );
        }

        return $this->responseData($response->status(), $response->json());
    }

    /**
     * @return array<string, mixed>
     */
    private function get(string $endpoint): array
    {
        $apiKey = $this->apiKey();

        try {
            $response = Http::baseUrl(config('services.migo.base_url'))
                ->acceptJson()
                ->get($endpoint, ['token' => $apiKey]);
        } catch (ConnectionException $exception) {
            throw new MigoApiException(
                'No se pudo conectar con MIGO. Verifica tu conexión e inténtalo nuevamente.',
                previous: $exception,
            );
        }

        return $this->responseData($response->status(), $response->json());
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return list<array<string, mixed>>
     */
    private function postList(string $endpoint, array $payload): array
    {
        $data = $this->post($endpoint, $payload);
        $items = $data['data'] ?? null;

        if (! is_array($items) || ! array_is_list($items)) {
            throw new MigoApiException('MIGO devolvió una lista con un formato inesperado.');
        }

        foreach ($items as $item) {
            if (! is_array($item) || array_is_list($item)) {
                throw new MigoApiException('MIGO devolvió una lista con un formato inesperado.');
            }
        }

        return $items;
    }

    /**
     * @return array<string, mixed>
     */
    private function responseData(int $status, mixed $body): array
    {
        if ($status === 401 || $status === 403) {
            throw new MigoApiException('MIGO rechazó la autenticación. Revisa la clave API y el acceso de tu plan.');
        }

        if ($status === 404) {
            throw new MigoApiException('MIGO no encontró el dato solicitado.');
        }

        if ($status === 429) {
            throw new MigoApiException('MIGO indicó que se alcanzó el límite de consultas de tu plan.');
        }

        if ($status < 200 || $status >= 300) {
            throw new MigoApiException("MIGO respondió con un error HTTP {$status}. Intenta nuevamente.");
        }

        if (! is_array($body)) {
            throw new MigoApiException('MIGO devolvió una respuesta que no es JSON válido.');
        }

        if (($body['success'] ?? false) !== true) {
            $message = $body['message'] ?? null;

            throw new MigoApiException(is_string($message) && trim($message) !== ''
                ? $message
                : 'MIGO no pudo completar la consulta.');
        }

        return $body;
    }

    private function apiKey(): string
    {
        $apiKey = config('services.migo.key');

        if (! is_string($apiKey) || trim($apiKey) === '') {
            throw new MigoApiException('Configura MIGO_API_KEY en el archivo .env para usar las consultas.');
        }

        return trim($apiKey);
    }

    private function stringValue(mixed $value): ?string
    {
        if (! is_scalar($value)) {
            return null;
        }

        $text = trim((string) $value);

        return $text === '' ? null : $text;
    }
}

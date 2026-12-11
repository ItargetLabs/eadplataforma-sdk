<?php

declare(strict_types=1);

namespace EadPlataformaSdk;

use EadPlataformaSdk\Exception\ApiException;
use EadPlataformaSdk\Exception\TransportException;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Exception\RequestException;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

/**
 * Base dos clients de recurso: autenticação (x-auth-token), envio da requisição,
 * leitura do envelope {http_status, message, data} e conversão de erros em exceções.
 */
class EadPlataformaBaseClient
{
    private Client $httpClient;
    private LoggerInterface $logger;

    public function __construct(
        private readonly Store $store,
        ?Client $httpClient = null,
        ?LoggerInterface $logger = null
    ) {
        $this->httpClient = $httpClient ?? new Client([
            'timeout' => 30,
            'connect_timeout' => 10,
            'verify' => true,
        ]);
        $this->logger = $logger ?? new NullLogger();
    }

    /**
     * @param array<string, scalar|null> $query
     * @return array<int|string, mixed>
     */
    protected function get(string $path, array $query = []): array
    {
        return $this->request('GET', $path, ['query' => $this->filterParams($query)]);
    }

    /**
     * Envia o corpo como multipart/form-data, formato documentado pela API.
     *
     * @param array<string, scalar|null> $fields
     * @return array<int|string, mixed>
     */
    protected function postForm(string $path, array $fields): array
    {
        return $this->request('POST', $path, ['multipart' => $this->toMultipart($fields)]);
    }

    /**
     * @param array<string, scalar|null> $fields
     * @return array<int|string, mixed>
     */
    protected function putForm(string $path, array $fields): array
    {
        return $this->request('PUT', $path, ['multipart' => $this->toMultipart($fields)]);
    }

    /**
     * @return array<int|string, mixed>
     */
    protected function delete(string $path): array
    {
        return $this->request('DELETE', $path);
    }

    /**
     * @param array<string, mixed> $options Opções do Guzzle
     * @return array<int|string, mixed>
     */
    protected function request(string $method, string $path, array $options = []): array
    {
        $url = $this->store->getEnvironment()->getApiUrl() . ltrim($path, '/');

        $headers = $this->defaultHeaders();
        if (isset($options['headers']) && is_array($options['headers'])) {
            $headers = array_merge($headers, $options['headers']);
        }
        $options['headers'] = $headers;

        $this->logger->debug('EAD Plataforma request', ['method' => $method, 'url' => $url]);

        try {
            $response = $this->httpClient->request($method, $url, $options);
        } catch (RequestException $exception) {
            $response = $exception->getResponse();
            if ($response === null) {
                throw new TransportException($exception->getMessage(), 0, $exception);
            }

            throw $this->toApiException($response->getStatusCode(), (string) $response->getBody(), $exception);
        } catch (GuzzleException $exception) {
            throw new TransportException($exception->getMessage(), 0, $exception);
        }

        $statusCode = $response->getStatusCode();
        $rawBody = (string) $response->getBody();

        $this->logger->debug('EAD Plataforma response', ['method' => $method, 'url' => $url, 'status' => $statusCode]);

        $body = $this->decode($rawBody);

        // Alguns erros chegam com HTTP 200 e o status real no envelope.
        $envelopeStatus = $body['http_status'] ?? null;
        if (is_numeric($envelopeStatus) && (int) $envelopeStatus >= 400) {
            throw $this->toApiException((int) $envelopeStatus, $rawBody);
        }

        return $body;
    }

    /**
     * @return array<string, string>
     */
    protected function defaultHeaders(): array
    {
        return [
            'x-auth-token' => $this->store->getToken(),
            'Accept' => 'application/json',
            'User-Agent' => 'eadplataforma-sdk-php',
        ];
    }

    /**
     * Itens de uma listagem. Aceita "data" como lista, como objeto único
     * ou o corpo sem envelope; 204 (sem conteúdo) vira lista vazia.
     *
     * @param array<int|string, mixed> $body
     * @return list<array<string, mixed>>
     */
    protected function extractList(array $body): array
    {
        $data = array_key_exists('data', $body) || array_key_exists('http_status', $body)
            ? ($body['data'] ?? [])
            : $body;

        if (!is_array($data) || $data === []) {
            return [];
        }

        if (!array_is_list($data)) {
            /** @var array<string, mixed> $data */
            return [$data];
        }

        $items = [];
        foreach ($data as $item) {
            if (is_array($item) && !array_is_list($item)) {
                /** @var array<string, mixed> $item */
                $items[] = $item;
            }
        }

        return $items;
    }

    /**
     * Objeto em "data" de uma resposta de criação/alteração.
     *
     * @param array<int|string, mixed> $body
     * @return array<string, mixed>
     */
    protected function extractItem(array $body): array
    {
        return $this->extractList($body)[0] ?? [];
    }

    /**
     * @param array<string, scalar|null> $params
     * @return array<string, scalar>
     */
    private function filterParams(array $params): array
    {
        $filtered = [];
        foreach ($params as $key => $value) {
            if ($value === null || $value === '') {
                continue;
            }

            $filtered[$key] = is_bool($value) ? ($value ? '1' : '0') : $value;
        }

        return $filtered;
    }

    /**
     * @param array<string, scalar|null> $fields
     * @return list<array{name: string, contents: string}>
     */
    private function toMultipart(array $fields): array
    {
        $multipart = [];
        foreach ($this->filterParams($fields) as $name => $value) {
            $multipart[] = ['name' => $name, 'contents' => (string) $value];
        }

        return $multipart;
    }

    /**
     * @return array<int|string, mixed>
     */
    private function decode(string $body): array
    {
        if (trim($body) === '') {
            return [];
        }

        $decoded = json_decode($body, true);

        return is_array($decoded) ? $decoded : [];
    }

    private function toApiException(int $statusCode, string $rawBody, ?RequestException $previous = null): ApiException
    {
        $decoded = json_decode($rawBody, true);
        $body = is_array($decoded) ? $decoded : null;

        $message = $body['message'] ?? null;
        $message = is_string($message) && $message !== ''
            ? $message
            : sprintf('HTTP %d returned by EAD Plataforma API', $statusCode);

        $fields = is_array($body['data'] ?? null) ? array_filter($body['data'], 'is_string') : [];
        if ($fields !== []) {
            $message .= ' (fields: ' . implode(', ', $fields) . ')';
        }

        return new ApiException($message, $statusCode, $body, $rawBody, $previous);
    }
}

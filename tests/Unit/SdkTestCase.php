<?php

declare(strict_types=1);

namespace EadPlataformaSdk\Tests\Unit;

use EadPlataformaSdk\EadPlataforma;
use EadPlataformaSdk\Environment;
use EadPlataformaSdk\Store;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;

abstract class SdkTestCase extends TestCase
{
    protected const BASE_URL = 'https://escola-teste.eadplataforma.app';
    protected const API_URL = self::BASE_URL . '/api/1/';
    protected const TOKEN = 'test-token';

    /**
     * @var array<int, array<string, mixed>>
     */
    protected array $history = [];

    protected function store(): Store
    {
        return new Store(self::TOKEN, Environment::fromUrl(self::BASE_URL));
    }

    protected function httpClient(MockHandler $mock): Client
    {
        $this->history = [];
        $handlerStack = HandlerStack::create($mock);
        $handlerStack->push(Middleware::history($this->history));

        return new Client(['handler' => $handlerStack]);
    }

    protected function sdk(MockHandler $mock): EadPlataforma
    {
        return new EadPlataforma($this->store(), $this->httpClient($mock));
    }

    /**
     * Resposta no envelope da API: {http_status, message, data}.
     */
    protected function envelope(mixed $data, int $status = 200, string $message = 'Success'): Response
    {
        return new Response($status, ['Content-Type' => 'application/json'], json_encode([
            'http_status' => $status,
            'message' => $message,
            'data' => $data,
        ], JSON_THROW_ON_ERROR));
    }

    protected function requestAt(int $index): RequestInterface
    {
        $request = $this->history[$index]['request'] ?? null;
        $this->assertInstanceOf(RequestInterface::class, $request);

        return $request;
    }

    protected function lastRequest(): RequestInterface
    {
        $this->assertNotEmpty($this->history, 'No request was sent');

        return $this->requestAt(count($this->history) - 1);
    }

    /**
     * @return array<string, string>
     */
    protected function lastRequestQuery(): array
    {
        parse_str($this->lastRequest()->getUri()->getQuery(), $query);

        /** @var array<string, string> $query */
        return $query;
    }

    /**
     * Campos do corpo multipart/form-data da última requisição.
     *
     * @return array<string, string>
     */
    protected function lastRequestForm(): array
    {
        $request = $this->lastRequest();
        $contentType = $request->getHeaderLine('Content-Type');
        $this->assertStringStartsWith('multipart/form-data; boundary=', $contentType);

        $boundary = substr($contentType, strlen('multipart/form-data; boundary='));
        $fields = [];
        foreach (explode('--' . $boundary, (string) $request->getBody()) as $part) {
            if (preg_match('/name="([^"]+)"\r\n(?:[^\r\n]+\r\n)*\r\n(.*)\r\n$/s', $part, $match) === 1) {
                $fields[$match[1]] = $match[2];
            }
        }

        return $fields;
    }
}

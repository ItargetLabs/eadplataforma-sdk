<?php

declare(strict_types=1);

namespace EadPlataformaSdk\Tests\Unit;

use EadPlataformaSdk\Exception\ApiException;
use EadPlataformaSdk\Exception\EadPlataformaException;
use EadPlataformaSdk\Exception\TransportException;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\DataProvider;

final class BaseClientTest extends SdkTestCase
{
    public function testGetSendsAuthTokenAndFiltersQuery(): void
    {
        $client = $this->client(new MockHandler([$this->envelope([['id' => 1]])]));

        $result = $client->callGet('student', ['limit' => 2, 'email' => null, 'cpf' => '', 'flag' => true]);

        $request = $this->lastRequest();
        $this->assertSame('GET', $request->getMethod());
        $this->assertSame(self::API_URL . 'student?limit=2&flag=1', (string) $request->getUri());
        $this->assertSame(self::TOKEN, $request->getHeaderLine('x-auth-token'));
        $this->assertSame('application/json', $request->getHeaderLine('Accept'));
        $this->assertFalse($request->hasHeader('Authorization'));
        $this->assertSame([['id' => 1]], $result['data']);
    }

    public function testPostFormSendsMultipartWithoutEmptyFields(): void
    {
        $client = $this->client(new MockHandler([$this->envelope(['id' => 10])]));

        $client->callPostForm('student', ['nome' => 'Fulano', 'tipo' => 1, 'senha' => null]);

        $this->assertSame('POST', $this->lastRequest()->getMethod());
        $this->assertSame(['nome' => 'Fulano', 'tipo' => '1'], $this->lastRequestForm());
    }

    public function testEmptyBodyReturnsEmptyArray(): void
    {
        $client = $this->client(new MockHandler([new Response(204)]));

        $this->assertSame([], $client->callDelete('enrollment/1/0'));
    }

    /**
     * @param array<int|string, mixed> $body
     * @param list<array<string, mixed>> $expected
     */
    #[DataProvider('listShapes')]
    public function testExtractListAcceptsTheShapesTheApiMayReturn(array $body, array $expected): void
    {
        $client = $this->client(new MockHandler([]));

        $this->assertSame($expected, $client->callExtractList($body));
    }

    /**
     * @return array<string, array{array<int|string, mixed>, list<array<string, mixed>>}>
     */
    public static function listShapes(): array
    {
        return [
            'envelope with list' => [
                ['http_status' => 200, 'data' => [['id' => 1], ['id' => 2]]],
                [['id' => 1], ['id' => 2]],
            ],
            'envelope with one object' => [['http_status' => 200, 'data' => ['id' => 1]], [['id' => 1]]],
            'envelope with null data' => [['http_status' => 200, 'message' => 'Success', 'data' => null], []],
            'bare list' => [[['id' => 1]], [['id' => 1]]],
            'bare object' => [['id' => 1], [['id' => 1]]],
            'no content' => [[], []],
        ];
    }

    public function testHttpErrorBecomesApiException(): void
    {
        $client = $this->client(new MockHandler([
            new Response(401, [], '{"http_status":401,"message":"Token not found"}'),
        ]));

        try {
            $client->callGet('student');
            $this->fail('ApiException was not thrown');
        } catch (ApiException $exception) {
            $this->assertSame('Token not found', $exception->getMessage());
            $this->assertSame(401, $exception->getStatusCode());
            $this->assertTrue($exception->isUnauthorized());
            $this->assertInstanceOf(EadPlataformaException::class, $exception);
        }
    }

    public function testInvalidFieldsAreExposedAndAddedToTheMessage(): void
    {
        $client = $this->client(new MockHandler([
            $this->envelope(['email', 'nome'], 406, 'Error'),
        ]));

        try {
            $client->callPostForm('student', []);
            $this->fail('ApiException was not thrown');
        } catch (ApiException $exception) {
            $this->assertSame('Error (fields: email, nome)', $exception->getMessage());
            $this->assertSame(['email', 'nome'], $exception->getInvalidFields());
            $this->assertSame(406, $exception->getStatusCode());
        }
    }

    public function testErrorInsideHttp200EnvelopeIsRaised(): void
    {
        $client = $this->client(new MockHandler([
            new Response(200, [], '{"http_status":429,"message":"Too many requests"}'),
        ]));

        try {
            $client->callGet('student');
            $this->fail('ApiException was not thrown');
        } catch (ApiException $exception) {
            $this->assertTrue($exception->isRateLimited());
            $this->assertSame('Too many requests', $exception->getMessage());
        }
    }

    public function testNonJsonErrorUsesFallbackMessage(): void
    {
        $client = $this->client(new MockHandler([new Response(500, [], 'Internal Server Error')]));

        try {
            $client->callGet('student');
            $this->fail('ApiException was not thrown');
        } catch (ApiException $exception) {
            $this->assertSame('HTTP 500 returned by EAD Plataforma API', $exception->getMessage());
            $this->assertNull($exception->getBody());
            $this->assertSame('Internal Server Error', $exception->getRawBody());
            $this->assertTrue($exception->isServerError());
        }
    }

    public function testNetworkErrorBecomesTransportException(): void
    {
        $client = $this->client(new MockHandler([
            new ConnectException('Connection refused', new Request('GET', 'student')),
        ]));

        $this->expectException(TransportException::class);
        $this->expectExceptionMessage('Connection refused');

        $client->callGet('student');
    }

    private function client(MockHandler $mock): TestableClient
    {
        return new TestableClient($this->store(), $this->httpClient($mock));
    }
}

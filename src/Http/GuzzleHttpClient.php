<?php

declare(strict_types=1);

namespace Kimai\Http;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\ClientException;
use GuzzleHttp\Exception\ServerException as GuzzleServerException;
use Kimai\Exception\AuthenticationException;
use Kimai\Exception\ForbiddenException;
use Kimai\Exception\KimaiException;
use Kimai\Exception\NotFoundException;
use Kimai\Exception\RateLimitException;
use Kimai\Exception\ServerException;
use Kimai\Exception\ValidationException;
use Psr\Http\Message\ResponseInterface;
use Throwable;

final class GuzzleHttpClient implements HttpClientInterface
{
    private Client $client;

    /** @var array{page: int, perPage: int, totalCount: int, totalPages: int}|null */
    private ?array $paginationInfo = null;

    /** @phpstan-ignore constructor.unusedParameter (kept for backwards compatibility) */
    public function __construct(string $baseUrl, string $apiToken, ?string $username = null, ?Client $client = null)
    {
        $this->client = $client ?? new Client([
            'base_uri' => rtrim($baseUrl, '/') . '/api/',
            'headers' => [
                'Authorization' => 'Bearer ' . $apiToken,
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ],
            'http_errors' => true,
        ]);
    }

    public function get(string $endpoint, array $query = []): array
    {
        $response = $this->request('GET', $endpoint, ['query' => $query]);
        $this->extractPaginationInfo($response);

        return $this->decodeResponse($response);
    }

    public function post(string $endpoint, array $data = []): array
    {
        return $this->decodeResponse($this->request('POST', $endpoint, ['json' => $data]));
    }

    public function patch(string $endpoint, array $data = []): array
    {
        return $this->decodeResponse($this->request('PATCH', $endpoint, ['json' => $data]));
    }

    public function delete(string $endpoint): void
    {
        $this->request('DELETE', $endpoint);
    }

    public function getPaginationInfo(): ?array
    {
        return $this->paginationInfo;
    }

    /**
     * @param array<string, mixed> $options
     */
    private function request(string $method, string $endpoint, array $options = []): ResponseInterface
    {
        try {
            return $this->client->request($method, ltrim($endpoint, '/'), $options);
        } catch (ClientException $e) {
            $this->handleClientException($e);
        } catch (GuzzleServerException $e) {
            $response = $e->getResponse();
            throw new ServerException(
                'Server error: ' . $e->getMessage(),
                $response->getStatusCode(),
                (string) $response->getBody(),
                $e,
            );
        }
    }

    private function handleClientException(ClientException $e): never
    {
        $response = $e->getResponse();
        $statusCode = $response->getStatusCode();
        $body = (string) $response->getBody();
        $message = $this->extractErrorMessage($body) ?? $e->getMessage();

        throw match ($statusCode) {
            401 => new AuthenticationException($message, $statusCode, $body, $e),
            403 => new ForbiddenException($message, $statusCode, $body, $e),
            404 => new NotFoundException($message, $statusCode, $body, $e),
            429 => new RateLimitException($message, $this->extractRetryAfter($response), $body),
            400 => $this->createValidationException($message, $statusCode, $body, $e),
            default => new KimaiException($message, $statusCode, $body, $e),
        };
    }

    private function createValidationException(
        string $message,
        int $statusCode,
        string $body,
        Throwable $previous,
    ): ValidationException {
        $exception = new ValidationException($message, $statusCode, $body, $previous);
        $decoded = json_decode($body, true);

        if (\is_array($decoded) && isset($decoded['errors']) && \is_array($decoded['errors'])) {
            $exception->setErrors($decoded['errors']);
        }

        return $exception;
    }

    private function extractErrorMessage(string $body): ?string
    {
        $decoded = json_decode($body, true);

        return \is_array($decoded) ? ($decoded['message'] ?? $decoded['error'] ?? null) : null;
    }

    private function extractRetryAfter(ResponseInterface $response): ?int
    {
        $retryAfter = $response->getHeaderLine('Retry-After');

        return $retryAfter !== '' ? (int) $retryAfter : null;
    }

    /**
     * @return array<string, mixed>
     */
    private function decodeResponse(ResponseInterface $response): array
    {
        $body = (string) $response->getBody();

        if ($body === '') {
            return [];
        }

        $decoded = json_decode($body, true);

        return \is_array($decoded) ? $decoded : [];
    }

    private function extractPaginationInfo(ResponseInterface $response): void
    {
        $page = $response->getHeaderLine('X-Page');

        if ($page === '') {
            $this->paginationInfo = null;
            return;
        }

        $this->paginationInfo = [
            'page' => (int) $page,
            'perPage' => (int) $response->getHeaderLine('X-Per-Page'),
            'totalCount' => (int) $response->getHeaderLine('X-Total-Count'),
            'totalPages' => (int) $response->getHeaderLine('X-Total-Pages'),
        ];
    }
}

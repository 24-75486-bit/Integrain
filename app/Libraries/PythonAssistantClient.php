<?php

namespace App\Libraries;

use RuntimeException;
use Throwable;

class PythonAssistantClient
{
    private string $baseUrl;
    private string $apiKey;

    public function __construct()
    {
        $this->baseUrl = rtrim((string) env('AI_SERVICE_URL', 'http://127.0.0.1:8001'), '/');
        $this->apiKey = (string) env('AI_SERVICE_API_KEY', '');
    }

    public function post(string $path, array $payload): array
    {
        if ($this->apiKey === '') {
            throw new RuntimeException('AI service is not configured. Set AI_SERVICE_API_KEY in .env.');
        }

        try {
            $response = service('curlrequest')->request('POST', $this->baseUrl . $path, [
                'headers' => ['X-Integrain-Service-Key' => $this->apiKey, 'Accept' => 'application/json'],
                'json' => $payload,
                'http_errors' => false,
                'timeout' => 35,
                'connect_timeout' => 4,
            ]);
        } catch (Throwable $e) {
            log_message('error', 'Python assistant request failed: {message}', ['message' => $e->getMessage()]);
            throw new RuntimeException('The assistant service is temporarily unavailable. Please try again.');
        }

        $status = $response->getStatusCode();
        $body = (string) $response->getBody();
        if ($status < 200 || $status >= 300) {
            log_message('error', 'Python assistant returned HTTP {status}: {body}', ['status' => $status, 'body' => substr($body, 0, 500)]);
            throw new RuntimeException('The assistant could not process that request. Please try again.');
        }

        $decoded = json_decode($body, true);
        if (! is_array($decoded)) {
            throw new RuntimeException('The assistant returned an invalid response.');
        }
        return $decoded;
    }

    public function generateResume(array $draft): string
    {
        if ($this->apiKey === '') {
            throw new RuntimeException('AI service is not configured.');
        }
        try {
            $response = service('curlrequest')->request('POST', $this->baseUrl . '/api/resumes/generate', [
                'headers' => ['X-Integrain-Service-Key' => $this->apiKey, 'Accept' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
                'json' => ['resume' => $draft],
                'http_errors' => false,
                'timeout' => 35,
                'connect_timeout' => 4,
            ]);
        } catch (Throwable $e) {
            log_message('error', 'Python resume request failed: {message}', ['message' => $e->getMessage()]);
            throw new RuntimeException('Resume generation is temporarily unavailable. Please try again.');
        }
        if ($response->getStatusCode() !== 200) {
            log_message('error', 'Python resume service returned HTTP {status}', ['status' => $response->getStatusCode()]);
            throw new RuntimeException('Resume generation failed. Please try again.');
        }
        return (string) $response->getBody();
    }
}

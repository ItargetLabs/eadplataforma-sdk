<?php

declare(strict_types=1);

namespace EadPlataformaSdk;

use EadPlataformaSdk\Exception\ValidationException;

/**
 * A EAD Plataforma não tem sandbox: cada escola tem o próprio domínio
 * (https://seu-subdominio.eadplataforma.app ou um domínio personalizado).
 */
final class Environment
{
    private function __construct(private readonly string $baseUrl)
    {
    }

    /**
     * @param string $baseUrl Endereço HTTPS da plataforma, sem o caminho da API.
     *                        Se vier com "/api/1" no final, ele é removido.
     */
    public static function fromUrl(string $baseUrl): self
    {
        $url = rtrim(trim($baseUrl), '/');
        $url = (string) preg_replace('#/api/1$#', '', $url);

        if (filter_var($url, FILTER_VALIDATE_URL) === false || !str_starts_with(strtolower($url), 'https://')) {
            throw new ValidationException('baseUrl must be a valid HTTPS URL');
        }

        return new self($url);
    }

    /**
     * Atalho para https://{subdominio}.eadplataforma.app
     */
    public static function fromSubdomain(string $subdomain): self
    {
        $subdomain = strtolower(trim($subdomain));
        if (preg_match('/^[a-z0-9]([a-z0-9-]*[a-z0-9])?$/', $subdomain) !== 1) {
            throw new ValidationException('subdomain is invalid');
        }

        return new self('https://' . $subdomain . '.eadplataforma.app');
    }

    public function getBaseUrl(): string
    {
        return $this->baseUrl;
    }

    public function getApiUrl(): string
    {
        return $this->baseUrl . '/api/1/';
    }
}

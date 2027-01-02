<?php

declare(strict_types=1);

namespace App\Tests\Support;

use CurlHandle;

/**
 * Faux Internet pour la lecture de pages : aucune requête ne quitte la machine.
 */
final class FakeWeb
{
    /** @var array<string, array{status?: int, headers?: list<string>, body?: string, errno?: int, ip?: string, transfer?: float}> */
    public array $pages = [];

    /** @var list<string> */
    public array $requested = [];

    /** @var array<int, array{url: string, options: array<int, mixed>, page: array<string, mixed>}> */
    private array $handles = [];

    public function install(string $ip = '93.184.216.34'): void
    {
        Fakes::set('App\\Shared\\Security\\gethostbynamel', static fn (): array => [$ip]);
        Fakes::set('App\\Shared\\Security\\dns_get_record', static fn (): array => []);
        Fakes::set('App\\SiteAudit\\Http\\curl_init', function (string $url): CurlHandle {
            $handle = curl_init();
            $this->requested[] = $url;
            $this->handles[spl_object_id($handle)] = [
                'url' => $url,
                'options' => [],
                'page' => $this->pages[$url] ?? ['status' => 404, 'body' => 'absent'],
            ];

            return $handle;
        });
        Fakes::set('App\\SiteAudit\\Http\\curl_setopt_array', function (CurlHandle $handle, array $options): bool {
            $this->handles[spl_object_id($handle)]['options'] = $options;

            return true;
        });
        Fakes::set('App\\SiteAudit\\Http\\curl_setopt', static fn (): bool => true);
        Fakes::set('App\\SiteAudit\\Http\\curl_exec', function (CurlHandle $handle): bool {
            ['options' => $options, 'page' => $page] = $this->handles[spl_object_id($handle)];
            foreach (array_merge(['HTTP/1.1 200 OK', 'sans séparateur'], $page['headers'] ?? [], ['']) as $line) {
                $options[CURLOPT_HEADERFUNCTION]($handle, $line . "\r\n");
            }
            foreach (str_split($page['body'] ?? '', 65536) as $chunk) {
                if ($options[CURLOPT_WRITEFUNCTION]($handle, $chunk) === 0) {
                    break;
                }
            }

            return true;
        });
        Fakes::set('App\\SiteAudit\\Http\\curl_errno', fn (CurlHandle $handle): int => $this->handles[spl_object_id($handle)]['page']['errno'] ?? 0);
        Fakes::set('App\\SiteAudit\\Http\\curl_getinfo', function (CurlHandle $handle, int $option) use ($ip): mixed {
            $page = $this->handles[spl_object_id($handle)]['page'];

            return match ($option) {
                CURLINFO_RESPONSE_CODE => $page['status'] ?? 200,
                CURLINFO_PRIMARY_IP => $page['ip'] ?? $ip,
                CURLINFO_STARTTRANSFER_TIME => $page['transfer'] ?? 0.2,
                default => 0.4,
            };
        });
    }
}

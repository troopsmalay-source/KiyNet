<?php

namespace App\Support;

use App\Models\PlatformSetting;
use RuntimeException;

/**
 * Runtime platform settings.
 *
 * Two layers:
 *  1. .env backed infrastructure keys (database, mail, app URL/domain) that the
 *     Laravel bootstrap must see before the app boots. These are written to
 *     .env and only take effect after `php artisan config:clear`.
 *  2. Database backed display settings (branding, billing defaults) that the
 *     application reads on every request.
 */
class PlatformSettings
{
    /** Keys stored in the database, grouped for the settings page. */
    public const DB_DEFAULTS = [
        'branding' => [
            'company_name' => 'PT Kreasi Indokarya Network',
            'support_email' => 'support@kiynet.id',
            'support_phone' => '',
            'invoice_prefix' => 'KIN',
        ],
        'billing' => [
            'currency' => 'IDR',
            'due_days' => '10',
            'tax_percent' => '0',
            'invoice_footer' => '',
        ],
        'domain' => [
            'primary_domain' => '',
            'subdomain_suffix' => '',
            'force_https' => '1',
        ],
    ];

    /** @var array<string, array<string, string>>|null */
    protected ?array $cache = null;

    public function all(): array
    {
        if ($this->cache !== null) {
            return $this->cache;
        }

        $stored = PlatformSetting::query()->get()
            ->groupBy('group')
            ->map(fn ($rows) => $rows->pluck('value', 'key')->all())
            ->all();

        $result = [];
        foreach (self::DB_DEFAULTS as $group => $defaults) {
            $result[$group] = array_merge($defaults, array_filter(
                $stored[$group] ?? [],
                fn ($value) => $value !== null,
            ));
        }

        return $this->cache = $result;
    }

    public function get(string $key, ?string $default = null): ?string
    {
        [$group, $name] = array_pad(explode('.', $key, 2), 2, 'value');

        return $this->all()[$group][$name] ?? $default;
    }

    /**
     * @param  array<string, mixed>  $values  keyed as "group.key"
     */
    public function putMany(array $values): void
    {
        foreach ($values as $fullKey => $value) {
            [$group, $key] = explode('.', $fullKey, 2);

            PlatformSetting::query()->updateOrCreate(
                ['group' => $group, 'key' => $key],
                ['value' => $value === null ? null : (string) $value],
            );
        }

        $this->cache = null;
    }

    /**
     * Effective application URL: stored domain wins over APP_URL so a rename does
     * not need shell access.
     */
    public function appUrl(): string
    {
        $settings = $this->all()['domain'];
        $scheme = $settings['force_https'] === '1' ? 'https' : 'http';

        if (($settings['primary_domain'] ?? '') !== '') {
            return $scheme.'://'.$settings['primary_domain'];
        }

        return (string) config('app.url', url('/'));
    }

    /**
     * Host used for the session cookie. Null means "same host that served the
     * request", which is what most deployments want.
     */
    public function sessionDomain(): ?string
    {
        $suffix = trim((string) ($this->all()['domain']['subdomain_suffix'] ?? ''));

        return $suffix === '' ? null : '.'.ltrim($suffix, '.');
    }

    /**
     * Write keys into .env without touching unrelated lines. Returns the keys
     * that changed.
     *
     * @param  array<string, string|null>  $values
     *
     * @throws RuntimeException when .env is missing or not writable
     */
    public function writeEnv(array $values): array
    {
        $path = app()->environmentFilePath();

        if (! is_file($path)) {
            throw new RuntimeException('File .env tidak ditemukan di '.$path.'.');
        }

        $original = file_get_contents($path);

        if ($original === false || ! is_writable($path)) {
            throw new RuntimeException('File .env tidak dapat ditulis oleh web server.');
        }

        $changed = [];
        $lines = preg_split('/\R/', $original) ?: [];

        foreach ($values as $key => $value) {
            if (! preg_match('/^[A-Z0-9_]+$/', $key)) {
                continue;
            }

            if ($value === null) {
                continue;
            }

            $value = (string) $value;
            $encoded = $this->encodeEnvValue($value);
            $found = false;

            foreach ($lines as $index => $line) {
                if (preg_match('/^'.preg_quote($key, '/').'=(.*)$/', $line, $matches)) {
                    if ($matches[1] !== $encoded) {
                        $changed[$key] = $value;
                        $lines[$index] = $key.'='.$encoded;
                    }
                    $found = true;
                    break;
                }
            }

            if (! $found) {
                $changed[$key] = $value;
                $lines[] = $key.'='.$encoded;
            }
        }

        if ($changed === []) {
            return [];
        }

        $backup = $path.'.bak.'.date('YmdHis');
        copy($path, $backup);

        if (file_put_contents($path, implode(PHP_EOL, $lines).PHP_EOL) === false) {
            throw new RuntimeException('Gagal menyimpan .env.');
        }

        return $changed;
    }

    protected function encodeEnvValue(string $value): string
    {
        if ($value === '' || preg_match('/^[A-Za-z0-9_.:\/@+-]+$/', $value)) {
            return $value;
        }

        return '"'.str_replace(['\\', '"'], ['\\\\', '\\"'], $value).'"';
    }

    /**
     * Live probe of a database connection definition.
     *
     * @param  array<string, mixed>  $config
     * @return array{ok: bool, message: string, server: ?string, latency_ms: ?int}
     */
    public function probeDatabase(array $config): array
    {
        $driver = $config['driver'] ?? 'pgsql';

        try {
            $pdo = app('db')->build($config)->getPdo();
            $started = microtime(true);
            $pdo->query('select 1');
            $latency = (int) round((microtime(true) - $started) * 1000);

            $server = match ($driver) {
                'pgsql' => (string) $pdo->query('show server_version')->fetchColumn(),
                'mysql', 'mariadb' => (string) $pdo->query('select version()')->fetchColumn(),
                default => null,
            };

            $tables = $pdo->query($driver === 'sqlite'
                ? "select count(*) from sqlite_master where type='table'"
                : 'select count(*) from information_schema.tables where table_schema = current_schema()')
                ->fetchColumn();

            return [
                'ok' => true,
                'message' => 'Koneksi berhasil. '.$tables.' tabel terdeteksi.',
                'server' => ($driver === 'mariadb' ? 'MariaDB ' : ($driver === 'pgsql' ? 'PostgreSQL ' : '')).$server,
                'latency_ms' => $latency,
            ];
        } catch (\Throwable $exception) {
            return [
                'ok' => false,
                'message' => $exception->getMessage(),
                'server' => null,
                'latency_ms' => null,
            ];
        }
    }
}

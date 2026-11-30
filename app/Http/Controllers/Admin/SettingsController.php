<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\PlatformSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Throwable;

/**
 * Platform settings: database connection (with live test), domain/URL, network
 * driver, RADIUS projection, RouterOS API, outbox/accounting knobs, and the
 * branding/billing identity used on documents.
 *
 * Infrastructure values live in .env (they must exist before the framework
 * boots); display values live in the database. Secrets are never rendered back
 * to the browser.
 */
class SettingsController extends Controller
{
    public function __construct(private readonly PlatformSettings $settings) {}

    public function edit(Request $request): View
    {
        $db = config('database.connections.'.config('database.default'));
        $radiusConnection = (string) config('network.radius.connection', '');
        $radiusConfigured = $radiusConnection !== ''
            && is_array(config('database.connections.'.$radiusConnection));
        $radiusDatabaseQueryOk = false;

        if ($radiusConfigured) {
            try {
                DB::connection($radiusConnection)->select('select 1');
                $radiusDatabaseQueryOk = true;
            } catch (Throwable) {
                // Do not expose database connection details on the settings page.
            }
        }

        $tableCount = static function (string $table): ?int {
            try {
                return Schema::hasTable($table) ? DB::table($table)->count() : null;
            } catch (Throwable) {
                return null;
            }
        };

        return view('admin.settings.edit', [
            'database' => [
                'connection' => config('database.default'),
                'driver' => $db['driver'] ?? null,
                'host' => $db['host'] ?? null,
                'port' => $db['port'] ?? null,
                'database' => $db['database'] ?? null,
                'username' => $db['username'] ?? null,
                'has_password' => ($db['password'] ?? '') !== '',
                'ssl_mode' => $db['sslmode'] ?? null,
            ],
            'radius' => [
                'connection' => $radiusConnection,
                'configured' => $radiusConfigured,
                'database_query_ok' => $radiusDatabaseQueryOk,
                'server_address' => config('network.radius.server_address'),
                'schema_version' => config('network.radius.schema_version'),
            ],
            'network' => [
                'driver' => config('network.driver'),
                'router_total' => $tableCount('routers'),
                'nas_total' => $tableCount('nas_devices'),
                'routeros_enabled' => (bool) config('network.routeros.enabled'),
                'routeros_port' => (int) config('network.routeros.port'),
                'routeros_timeout' => (int) config('network.routeros.timeout_seconds'),
                'rate_template' => config('network.rate_limit.template'),
                'outbox_max_attempts' => (int) config('network.outbox.max_attempts'),
                'accounting_stale_minutes' => (int) config('network.accounting.stale_after_minutes'),
                'usage_timezone' => (string) config('network.accounting.timezone'),
            ],
            'timezones' => \DateTimeZone::listIdentifiers(),
            'app' => [
                'name' => config('app.name'),
                'env' => config('app.env'),
                'debug' => (bool) config('app.debug'),
                'url' => config('app.url'),
                'timezone' => config('app.timezone'),
                'effective_url' => $this->settings->appUrl(),
                'session_domain' => config('session.domain'),
                'session_secure' => (bool) config('session.secure'),
                'php_version' => PHP_VERSION,
                'laravel_version' => app()->version(),
                'has_pgsql' => extension_loaded('pdo_pgsql'),
                'env_writable' => is_file(app()->environmentFilePath())
                    && is_writable(app()->environmentFilePath()),
            ],
            'settings' => $this->settings->all(),
            'probe' => session('settings.probe'),
        ]);
    }

    public function updateDomain(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'primary_domain' => ['nullable', 'string', 'max:190', 'regex:/^[a-z0-9.-]+$/i'],
            'subdomain_suffix' => ['nullable', 'string', 'max:190', 'regex:/^\.?[a-z0-9.-]+$/i'],
            'force_https' => ['nullable', 'boolean'],
            'company_name' => ['required', 'string', 'max:120'],
            'support_email' => ['nullable', 'email', 'max:190'],
            'support_phone' => ['nullable', 'string', 'max:40'],
            'invoice_prefix' => ['required', 'string', 'max:12', 'regex:/^[A-Za-z0-9-]+$/'],
            'currency' => ['required', 'string', 'in:IDR,USD,SGD,EUR'],
            'due_days' => ['required', 'integer', 'min:1', 'max:90'],
            'tax_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'invoice_footer' => ['nullable', 'string', 'max:500'],
        ]);

        $this->settings->putMany([
            'domain.primary_domain' => strtolower(trim((string) $data['primary_domain'], " .\t\n\r\0\x0B")),
            'domain.subdomain_suffix' => strtolower(trim((string) $data['subdomain_suffix'], " \t\n\r\0\x0B")),
            'domain.force_https' => $request->boolean('force_https') ? '1' : '0',
            'branding.company_name' => $data['company_name'],
            'branding.support_email' => $data['support_email'] ?? '',
            'branding.support_phone' => $data['support_phone'] ?? '',
            'branding.invoice_prefix' => strtoupper($data['invoice_prefix']),
            'billing.currency' => $data['currency'],
            'billing.due_days' => (string) $data['due_days'],
            'billing.tax_percent' => (string) $data['tax_percent'],
            'billing.invoice_footer' => $data['invoice_footer'] ?? '',
        ]);

        $envMessages = $this->syncDomainEnv();

        return redirect()->route('admin.settings.edit')
            ->with('success', 'Pengaturan domain dan identitas tersimpan. '.$envMessages);
    }

    public function updateDatabase(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'db_connection' => ['required', 'in:pgsql,mysql,mariadb,sqlite'],
            'db_host' => ['required_unless:db_connection,sqlite', 'nullable', 'string', 'max:190'],
            'db_port' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'db_database' => ['required', 'string', 'max:190'],
            'db_username' => ['required_unless:db_connection,sqlite', 'nullable', 'string', 'max:120'],
            'db_password' => ['nullable', 'string', 'max:255'],
            'radius_connection' => ['nullable', 'string', 'max:60', 'regex:/^[a-z0-9_]+$/'],
        ]);

        $candidate = [
            'driver' => $data['db_connection'],
            'host' => $data['db_host'] ?? '',
            'port' => (string) ($data['db_port'] ?? ($data['db_connection'] === 'pgsql' ? 5432 : 3306)),
            'database' => $data['db_database'],
            'username' => $data['db_username'] ?? '',
            'password' => $data['db_password'] ?? (config('database.connections.'.config('database.default').'.password') ?? ''),
            'charset' => 'utf8',
            'prefix' => '',
            'sslmode' => config('database.connections.'.config('database.default').'.sslmode', 'prefer'),
        ];

        if ($data['db_connection'] === 'sqlite') {
            $candidate['database'] = database_path('database.sqlite');
            $candidate['foreign_key_constraints'] = true;
        }

        $probe = $this->settings->probeDatabase($candidate);

        if (! $probe['ok']) {
            $request->session()->flash('settings.probe', [
                'ok' => false,
                'message' => $probe['message'],
                'target' => $candidate['database'],
            ]);

            return redirect()->route('admin.settings.edit')
                ->withErrors(['db_database' => 'Koneksi gagal diuji: '.$probe['message']]);
        }

        try {
            $changed = $this->settings->writeEnv(array_filter([
                'DB_CONNECTION' => $data['db_connection'],
                'DB_HOST' => $data['db_connection'] === 'sqlite' ? null : $data['db_host'],
                'DB_PORT' => $data['db_connection'] === 'sqlite' ? null : (string) $candidate['port'],
                'DB_DATABASE' => $candidate['database'],
                'DB_USERNAME' => $data['db_connection'] === 'sqlite' ? null : $data['db_username'],
                'DB_PASSWORD' => $data['db_password'] !== null && $data['db_password'] !== ''
                    ? $data['db_password']
                    : null,
                'RADIUS_DB_CONNECTION' => ($data['radius_connection'] ?? '') !== ''
                    ? $data['radius_connection']
                    : null,
            ], fn ($value) => $value !== null));
        } catch (\RuntimeException $exception) {
            return redirect()->route('admin.settings.edit')
                ->withErrors(['db_database' => $exception->getMessage()]);
        }

        Artisan::call('config:clear');

        return redirect()->route('admin.settings.edit')
            ->with('success', $changed === []
                ? 'Konfigurasi database tidak berubah.'
                : 'Konfigurasi database diperbarui ('.implode(', ', array_keys($changed)).'). Cache konfigurasi dibersihkan.');
    }

    public function testDatabase(Request $request): RedirectResponse
    {
        $config = config('database.connections.'.config('database.default'));
        $probe = $this->settings->probeDatabase($config);

        $request->session()->flash('settings.probe', [
            'ok' => $probe['ok'],
            'message' => $probe['message'],
            'server' => $probe['server'],
            'latency_ms' => $probe['latency_ms'],
            'target' => ($config['host'] ?? 'local').':'.($config['port'] ?? '').'/'.($config['database'] ?? ''),
        ]);

        return redirect()->route('admin.settings.edit');
    }

    public function updateNetwork(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'network_driver' => ['required', 'in:fake,radius'],
            'routeros_enabled' => ['nullable', 'boolean'],
            'routeros_port' => ['required', 'integer', 'min:1', 'max:65535'],
            'routeros_timeout' => ['required', 'integer', 'min:1', 'max:60'],
            'rate_template' => ['required', 'string', 'max:80'],
            'outbox_max_attempts' => ['required', 'integer', 'min:1', 'max:50'],
            'accounting_stale_minutes' => ['required', 'integer', 'min:5', 'max:1440'],
            'usage_timezone' => ['required', 'string', 'timezone'],
        ]);

        try {
            $changed = $this->settings->writeEnv([
                'NETWORK_DRIVER' => $data['network_driver'],
                'ROUTEROS_API_ENABLED' => $request->boolean('routeros_enabled') ? 'true' : 'false',
                'ROUTEROS_API_PORT' => (string) $data['routeros_port'],
                'ROUTEROS_API_TIMEOUT' => (string) $data['routeros_timeout'],
                'NETWORK_RATE_LIMIT_TEMPLATE' => $data['rate_template'],
                'NETWORK_OUTBOX_MAX_ATTEMPTS' => (string) $data['outbox_max_attempts'],
                'NETWORK_SESSION_STALE_MINUTES' => (string) $data['accounting_stale_minutes'],
                'NETWORK_USAGE_TIMEZONE' => $data['usage_timezone'],
            ]);
        } catch (\RuntimeException $exception) {
            return redirect()->route('admin.settings.edit')
                ->withErrors(['network_driver' => $exception->getMessage()]);
        }

        Artisan::call('config:clear');

        $timezoneChanged = array_key_exists('NETWORK_USAGE_TIMEZONE', $changed);
        $message = $changed === []
            ? 'Konfigurasi jaringan tidak berubah.'
            : 'Konfigurasi jaringan diperbarui ('.implode(', ', array_keys($changed)).').';

        if ($timezoneChanged) {
            $message .= ' Jalankan ulang `php artisan network:rollup-usage --days=7` agar bucket harian lama dihitung dengan zona waktu baru.';
        }

        return redirect()->route('admin.settings.edit')->with('success', $message);
    }

    /**
     * Keep APP_URL / SESSION_DOMAIN in sync with the stored domain so cookies and
     * absolute URLs follow the domain without a manual .env edit.
     */
    protected function syncDomainEnv(): string
    {
        $url = $this->settings->appUrl();
        $sessionDomain = $this->settings->sessionDomain();

        try {
            $changed = $this->settings->writeEnv([
                'APP_URL' => $url,
                'SESSION_DOMAIN' => $sessionDomain,
                'SESSION_SECURE_COOKIE' => $this->settings->get('domain.force_https') === '1' ? 'true' : 'false',
            ]);
        } catch (\RuntimeException $exception) {
            return 'APP_URL tidak berubah: '.$exception->getMessage();
        }

        if ($changed !== []) {
            Artisan::call('config:clear');
        }

        return $changed === []
            ? 'APP_URL sudah sinkron ('.$url.').'
            : 'APP_URL disinkronkan ke '.$url.'.';
    }
}

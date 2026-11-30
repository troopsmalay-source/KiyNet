<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PaymentGateway;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use JsonException;

/**
 * Registry kanal pembayaran dari halaman admin. Credential hanya bisa ditulis,
 * tidak pernah dikirim balik ke browser dalam bentuk apa pun.
 */
class PaymentGatewayController extends Controller
{
    private const METHODS = ['qris', 'virtual_account', 'transfer_manual', 'cash'];

    public function index(Request $request): View
    {
        return view('admin.gateway.index', [
            'gateways' => PaymentGateway::query()->orderBy('provider')->orderBy('id')->get(),
            'isSuperAdmin' => $request->user()->hasRole('super_admin'),
        ]);
    }

    public function update(Request $request, PaymentGateway $gateway): RedirectResponse
    {
        $data = $request->validate([
            'konfigurasi' => ['required', 'string', 'max:4000'],
            'credential' => ['nullable', 'string', 'max:2000'],
            'hapus_credential' => ['nullable', 'boolean'],
        ]);

        abort_unless(
            $request->user()->hasRole('super_admin') || (! filled($data['credential'] ?? null) && ! $request->boolean('hapus_credential')),
            403,
            'Hanya super admin yang boleh mengubah credential kanal.',
        );

        $gateway->konfigurasi = $this->configuration($data['konfigurasi']);

        if (filled($data['credential'] ?? null)) {
            $gateway->credential_encrypted = Crypt::encryptString($data['credential']);
        }

        if ($request->boolean('hapus_credential')) {
            $gateway->credential_encrypted = null;
        }

        $gateway->save();

        return redirect()
            ->route('admin.gateways.index')
            ->with('success', 'Kanal "'.$gateway->nama_kanal.'" diperbarui.');
    }

    public function toggle(PaymentGateway $gateway): RedirectResponse
    {
        $gateway->update(['is_active' => ! $gateway->is_active]);

        return redirect()
            ->route('admin.gateways.index')
            ->with('success', 'Kanal "'.$gateway->nama_kanal.'" '.($gateway->is_active ? 'diaktifkan' : 'dinonaktifkan').'.');
    }

    /**
     * @return array<string, mixed>
     */
    private function configuration(string $json): array
    {
        try {
            $config = json_decode($json, true, 8, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw ValidationException::withMessages(['konfigurasi' => 'Konfigurasi harus JSON valid.']);
        }

        if (! is_array($config) || array_is_list($config)) {
            throw ValidationException::withMessages(['konfigurasi' => 'Konfigurasi harus berupa objek JSON, bukan daftar atau nilai tunggal.']);
        }

        $methods = $config['methods'] ?? null;
        $methods = is_array($methods) ? array_values(array_filter($methods, 'is_string')) : [];

        if ($methods === []) {
            throw ValidationException::withMessages(['konfigurasi' => 'Isi "methods" dengan minimal satu metode pembayaran.']);
        }

        $unknown = array_diff($methods, self::METHODS);

        if ($unknown !== []) {
            throw ValidationException::withMessages(['konfigurasi' => 'Metode tidak dikenal: '.implode(', ', $unknown).'. Pilihan: '.implode(', ', self::METHODS).'.']);
        }

        $config['methods'] = $methods;

        return $config;
    }
}

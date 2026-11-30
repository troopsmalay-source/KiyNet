<?php

namespace App\Domain\Billing\Services;

use App\Models\Invoice;
use App\Models\PengingatTagihan;
use App\Models\Tagihan;
use DomainException;

/**
 * Dokumen invoice (`invoice`) dan log pengingat (`pengingat_tagihan`).
 *
 * `tagihan`/`tagihan_detail` tetap satu-satunya sumber kebenaran nilai tagihan
 * dan itemnya. Tabel `invoice` hanya menyimpan artefak dokumen: nomor, tanggal
 * terbit, file PDF, dan status terbit/batal untuk satu tagihan.
 */
class InvoiceDocumentService
{
    /**
     * Terbitkan/segarkan dokumen invoice untuk sebuah tagihan.
     *
     * `tanggal_terbit` adalah waktu issue pertama dan tidak bergeser saat issue
     * ulang (bukan `tagihan.created_at`, yang bisa berubah). Dokumen `batal`
     * tidak boleh dihidupkan lagi lewat jalur ini.
     *
     * @throws DomainException bila dokumen sudah dibatalkan
     */
    public function issue(Tagihan $tagihan): Invoice
    {
        $document = Invoice::query()->firstOrNew(['tagihan_id' => $tagihan->id]);

        if ($document->exists && $document->status === 'batal') {
            throw new DomainException(
                "Dokumen invoice {$document->nomor_invoice} sudah dibatalkan dan tidak bisa diterbitkan ulang.",
            );
        }

        $document->nomor_invoice = $tagihan->no_invoice;
        $document->status = 'terbit';
        $document->tanggal_terbit ??= now();
        $document->save();

        return $document;
    }

    /**
     * Tandai dokumen invoice batal saat tagihannya di-void.
     */
    public function void(Tagihan $tagihan): void
    {
        Invoice::query()
            ->where('tagihan_id', $tagihan->id)
            ->update(['status' => 'batal']);
    }

    /**
     * Catat satu pengiriman pengingat tagihan.
     */
    public function recordReminder(
        Tagihan $tagihan,
        string $kanal,
        string $tujuan,
        string $jenisPengingat,
        string $status = 'sent',
        ?string $responseProvider = null,
    ): PengingatTagihan {
        return PengingatTagihan::create([
            'tagihan_id' => $tagihan->id,
            'kanal' => $kanal,
            'tujuan' => mb_substr($tujuan, 0, 150),
            'jenis_pengingat' => mb_substr($jenisPengingat, 0, 50),
            'status' => $status,
            'response_provider' => $responseProvider,
            'dikirim_at' => $status === 'sent' ? now() : null,
        ]);
    }
}

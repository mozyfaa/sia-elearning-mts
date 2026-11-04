<?php

namespace App\Services;

use App\Enums\SppBillStatus;
use App\Models\SppBill;
use App\Models\SppPayment;
use App\Models\Student;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class RecordSppPayment
{
    public function __construct(private ReceiptNumberGenerator $generator) {}

    public function record(array $data, int $actor, $proof = null): SppPayment
    {
        $path = null;
        try {
            if ($proof) {
                $path = $proof->store('spp_proofs/'.$data['student_id'], 'local');
                if (! $path) {
                    throw new \RuntimeException('Upload failed');
                }
            }

            return DB::transaction(function () use ($data, $actor, $path) {
                abort_unless(DB::table('migrations')->where('migration', '0001_01_01_000000_create_users_table')->lockForUpdate()->first(), 500);
                Student::whereKey($data['student_id'])->lockForUpdate()->firstOrFail();
                $bills = SppBill::whereIn('id', $data['bill_ids'])->orderBy('id')->lockForUpdate()->get();
                if ($bills->count() !== count($data['bill_ids']) || $bills->contains(fn ($b) => $b->student_id !== (int) $data['student_id'] || $b->status !== SppBillStatus::UNPAID || $b->spp_payment_id !== null)) {
                    throw ValidationException::withMessages(['bill_ids' => 'Salah satu tagihan sudah dibayar atau bukan milik siswa ini. Muat ulang daftar tagihan.']);
                }
                $total = $bills->sum('amount');
                if ($total > 4294967295) {
                    throw ValidationException::withMessages(['bill_ids' => 'Total melampaui batas transaksi. Pilih lebih sedikit bulan.']);
                }
                $payment = SppPayment::create(['student_id' => $data['student_id'], 'receipt_number' => $this->generator->generate(Carbon::parse($data['paid_at'])), 'total_amount' => $total, 'method' => $data['method'], 'paid_at' => $data['paid_at'], 'note' => $data['note'] ?? null, 'proof_path' => $path, 'received_by' => $actor]);
                if (! $payment->exists) {
                    throw new \RuntimeException('Payment save failed');
                }
                foreach ($bills as $bill) {
                    if (! $bill->update(['status' => SppBillStatus::PAID, 'paid_at' => now(), 'spp_payment_id' => $payment->id])) {
                        throw new \RuntimeException('Bill save failed');
                    }
                }

                return $payment;
            }, 3);
        } catch (\Throwable $e) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            if ($e instanceof ValidationException) {
                throw $e;
            }
            throw ValidationException::withMessages(['payment' => 'Pembayaran gagal disimpan. Seluruh perubahan dibatalkan. Silakan coba lagi.']);
        }
    }
}

<?php

namespace App\Services;

use App\Enums\SppBillStatus;
use App\Enums\UserRole;
use App\Models\SppPayment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class VoidSppPayment
{
    public function void(SppPayment $payment, User $actor, string $reason): void
    {
        try {
            DB::transaction(function () use ($payment, $actor, $reason) {
                // Same first lock as RecordSppPayment and NumberSequence.
                if (! DB::table('migrations')->where('migration', '0001_01_01_000000_create_users_table')->lockForUpdate()->first()) {
                    $this->fail('Pengunci transaksi tidak tersedia. Hubungi pengelola.');
                }
                $admin = User::findOrFail($actor->id);
                abort_unless($admin->isActive() && $admin->role === UserRole::SUPERADMIN, 403);
                $current = SppPayment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
                if ($current->isVoided()) {
                    $this->fail('Pembayaran sudah dibatalkan. Muat ulang halaman untuk melihat keputusan terbaru.');
                }
                $bills = $current->bills()->orderBy('id')->lockForUpdate()->get();
                if ($bills->isEmpty() || $bills->contains(fn ($bill) => $bill->student_id !== $current->student_id || $bill->status !== SppBillStatus::PAID || $bill->paid_at === null) || (int) $bills->sum('amount') !== $current->total_amount) {
                    $this->fail('Data pembayaran dan tagihan tidak konsisten. Pembatalan ditolak, hubungi pengelola.');
                }
                if (! $current->update(['voided_at' => now(), 'voided_by' => $admin->id, 'void_reason' => $reason])) {
                    throw new \RuntimeException('Payment update failed');
                }
                foreach ($bills as $bill) {
                    if (! $bill->update(['status' => SppBillStatus::UNPAID, 'paid_at' => null, 'spp_payment_id' => null])) {
                        throw new \RuntimeException('Bill update failed');
                    }
                }
            }, 3);
        } catch (ValidationException|HttpExceptionInterface $e) {
            throw $e;
        } catch (\Throwable $e) {
            $this->fail('Pembatalan gagal disimpan. Seluruh perubahan dibatalkan. Muat ulang halaman dan coba lagi.');
        }
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['void' => $message]);
    }
}

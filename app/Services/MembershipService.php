<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Member;
use App\Models\Membership;
use App\Models\Coupon;
use App\Models\MembershipPackage;
use App\Models\MembershipReminder;
use App\Models\Payment;
use Illuminate\Support\Str;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class MembershipService
{
    /**
     * Aktifkan membership baru untuk member dan buat invoice-nya.
     * Bila member masih punya membership aktif, masa baru dimulai
     * sesudah yang lama berakhir supaya tidak ada hari yang hilang.
     */
    public function activate(Member $member, MembershipPackage $package, bool $paid = false, ?string $paymentMethod = null, ?Coupon $coupon = null): Membership
    {
        if (! $package->is_active) {
            throw new InvalidArgumentException('Paket tidak aktif.');
        }

        // Nomor invoice dihitung dari nomor terakhir, dua aktivasi
        // bersamaan bisa memilih nomor yang sama. Tabrakan unik
        // diulang dengan nomor berikutnya, bukan jadi error 500.
        $attempt = 0;
        while (true) {
            try {
                return $this->activateOnce($member, $package, $paid, $paymentMethod, $coupon);
            } catch (UniqueConstraintViolationException $e) {
                if (++$attempt >= 3) {
                    throw $e;
                }
            }
        }
    }

    private function activateOnce(Member $member, MembershipPackage $package, bool $paid, ?string $paymentMethod, ?Coupon $coupon): Membership
    {
        return DB::transaction(function () use ($member, $package, $paid, $paymentMethod, $coupon) {
            // Kupon dicek ulang di dalam transaksi supaya kuota tidak jebol.
            $price = $package->price;
            if ($coupon) {
                Coupon::whereKey($coupon->id)->lockForUpdate()->firstOrFail();
                $coupon = app(CouponService::class)->findUsable($coupon->code);
                $price = $coupon->discountedPrice($package->price);
            }
            $current = $member->latestActiveMembership();
            $starts = $current
                ? $current->ends_at->copy()->addDay()
                : now()->startOfDay();
            $ends = $starts->copy()->addDays($package->duration_days - 1);

            $membership = Membership::create([
                'member_id' => $member->id,
                'membership_package_id' => $package->id,
                'starts_at' => $starts->toDateString(),
                'ends_at' => $ends->toDateString(),
                'status' => 'active',
                'price_paid' => $price,
            ]);

            $invoice = Invoice::create([
                'member_id' => $member->id,
                'membership_id' => $membership->id,
                'number' => $this->nextInvoiceNumber(),
                'amount' => $price,
                'status' => $paid ? 'paid' : 'unpaid',
                'due_date' => now()->addDays(7)->toDateString(),
                'paid_at' => $paid ? now() : null,
                'payment_method' => $paid ? $paymentMethod : null,
            ]);
            if ($paid && $price > 0) {
                // Invoice lunas wajib punya baris ledger, kalau tidak
                // sisa bayarnya terbaca penuh dan bisa ditagih lagi.
                Payment::create([
                    'invoice_id' => $invoice->id,
                    'member_id' => $member->id,
                    'reference' => 'AKTIVASI-'.$invoice->number.'-'.Str::upper(Str::random(6)),
                    'amount' => $price,
                    'method' => $paymentMethod ?: 'tunai',
                    'status' => 'confirmed',
                    'paid_at' => now(),
                    'note' => 'Pembayaran saat aktivasi membership',
                ]);
            }

            if ($coupon) {
                app(CouponService::class)->redeem($coupon);
            }

            return $membership;
        });
    }

    /** Bekukan membership aktif, misalnya member cedera atau bepergian lama. */
    public function freeze(Membership $membership): Membership
    {
        if ($membership->status !== 'active') {
            throw new InvalidArgumentException('Hanya membership aktif yang bisa dibekukan.');
        }
        if ($membership->starts_at->isFuture()) {
            throw new InvalidArgumentException('Membership yang belum mulai tidak perlu dibekukan.');
        }
        if ($membership->ends_at->lt(now()->startOfDay())) {
            throw new InvalidArgumentException('Membership yang sudah berakhir tidak bisa dibekukan.');
        }
        $membership->update(['status' => 'frozen', 'frozen_at' => now()->toDateString()]);

        return $membership->refresh();
    }

    /** Cairkan lagi: tanggal akhir digeser sejumlah hari selama dibekukan. */
    public function unfreeze(Membership $membership): Membership
    {
        if ($membership->status !== 'frozen' || ! $membership->frozen_at) {
            throw new InvalidArgumentException('Membership ini tidak sedang dibekukan.');
        }
        $days = max(0, $membership->frozen_at->diffInDays(now()->startOfDay()));
        $membership->update([
            'status' => 'active',
            'frozen_at' => null,
            'freeze_days_total' => $membership->freeze_days_total + $days,
            'ends_at' => $membership->ends_at->copy()->addDays($days)->toDateString(),
        ]);

        return $membership->refresh();
    }

    /** Membership aktif yang berakhir dalam N hari, untuk daftar pengingat. */
    public function expiringWithin(int $days = 7)
    {
        return Membership::query()->expiringWithin($days)
            ->with(['member:id,name,phone,member_code', 'membershipPackage:id,name'])
            ->orderBy('ends_at')
            ->get();
    }

    /**
     * Membership mau berakhir yang belum diingatkan hari ini.
     * Inilah daftar yang aman dikirim ke gateway WhatsApp nanti.
     */
    public function pendingReminders(int $days = 7, string $channel = 'manual')
    {
        $expiring = $this->expiringWithin($days);
        $reminded = MembershipReminder::query()
            ->whereIn('membership_id', $expiring->pluck('id'))
            ->whereDate('reminded_on', now()->toDateString())
            ->where('channel', $channel)
            ->pluck('membership_id')
            ->flip();

        return $expiring->reject(fn (Membership $m) => $reminded->has($m->id))->values();
    }

    /** Catat pengingat terkirim, aman dipanggil dua kali di hari yang sama. */
    public function recordReminder(Membership $membership, string $channel = 'manual'): MembershipReminder
    {
        $existing = MembershipReminder::query()
            ->where('membership_id', $membership->id)
            ->whereDate('reminded_on', now()->toDateString())
            ->where('channel', $channel)
            ->first();
        if ($existing) {
            return $existing;
        }

        return MembershipReminder::firstOrCreate([
            'membership_id' => $membership->id,
            'reminded_on' => now()->toDateString(),
            'channel' => $channel,
        ]);
    }

    public function markPaid(Invoice $invoice, string $paymentMethod): Invoice
    {
        if ($invoice->status === 'paid') {
            return $invoice;
        }
        if ($invoice->status === 'void') {
            throw new InvalidArgumentException('Invoice sudah dibatalkan.');
        }
        if (! in_array($paymentMethod, PaymentService::METHODS, true)) {
            throw new InvalidArgumentException('Metode pembayaran tidak dikenal.');
        }
        // Lewat ledger supaya sisa bayar, riwayat, dan bukti bayar
        // konsisten dengan pembayaran cicilan biasa.
        if ($invoice->balance() > 0) {
            app(PaymentService::class)->record($invoice, $invoice->balance(), $paymentMethod);
        } else {
            $invoice->update(['status' => 'paid', 'paid_at' => now(), 'payment_method' => $paymentMethod]);
        }

        return $invoice->refresh();
    }

    /** Tandai membership yang sudah lewat tanggal akhir sebagai expired. */
    public function expireOverdue(): int
    {
        return Membership::query()
            ->where('status', 'active')
            ->whereDate('ends_at', '<', now()->toDateString())
            ->update(['status' => 'expired']);
    }

    private function nextInvoiceNumber(): string
    {
        $prefix = 'INV-'.now()->format('Ym').'-';
        $last = Invoice::query()
            ->where('number', 'like', $prefix.'%')
            ->orderByDesc('number')
            ->value('number');
        $seq = $last ? ((int) substr($last, -4)) + 1 : 1;

        return $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }
}

<?php

namespace App\Services;

use App\Models\Enquiry;
use App\Models\Member;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class EnquiryService
{
    /** Ubah enquiry jadi member baru. Email yang sama tidak dibuat dua kali. */
    public function convertToMember(Enquiry $enquiry): Member
    {
        return DB::transaction(function () use ($enquiry) {
            $enquiry = Enquiry::whereKey($enquiry->id)->lockForUpdate()->firstOrFail();
            if ($enquiry->status === 'converted') {
                throw new InvalidArgumentException('Enquiry ini sudah jadi member.');
            }
            $email = $enquiry->email ? strtolower(trim($enquiry->email)) : null;
            $member = $email
                ? Member::query()->whereRaw('LOWER(email) = ?', [$email])->lockForUpdate()->first()
                : null;
            $member ??= Member::create([
                'name' => $enquiry->name,
                'email' => $email,
                'phone' => $enquiry->phone,
                'joined_at' => now()->toDateString(),
                'status' => 'active',
            ]);
            $enquiry->update(['status' => 'converted']);

            return $member;
        });
    }
}

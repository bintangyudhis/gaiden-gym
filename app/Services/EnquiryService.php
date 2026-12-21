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
        if ($enquiry->status === 'converted') {
            throw new InvalidArgumentException('Enquiry ini sudah jadi member.');
        }

        return DB::transaction(function () use ($enquiry) {
            $member = $enquiry->email
                ? Member::query()->where('email', $enquiry->email)->first()
                : null;
            $member ??= Member::create([
                'name' => $enquiry->name,
                'email' => $enquiry->email,
                'phone' => $enquiry->phone,
                'joined_at' => now()->toDateString(),
                'status' => 'active',
            ]);
            $enquiry->update(['status' => 'converted']);

            return $member;
        });
    }
}

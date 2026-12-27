<?php

namespace App\Http\Controllers;

use App\Models\Enquiry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class EnquiryController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        // Kolom jebakan bot: manusia tidak melihatnya, bot mengisinya.
        if (filled($request->input('website'))) {
            return back()->with('sukses', 'Terima kasih, pertanyaanmu sudah kami terima. Admin akan menghubungi lewat WhatsApp.');
        }
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:30', 'regex:/^[+0-9][0-9\s\-]{8,19}$/'],
            'email' => ['nullable', 'email', 'max:150'],
            'membership_package_id' => ['nullable', 'integer',
                \Illuminate\Validation\Rule::exists('membership_packages', 'id')->where('is_active', true)],
            'message' => ['nullable', 'string', 'max:1000'],
        ]);
        $data['phone'] = preg_replace('/[\s\-]+/', '', $data['phone']);
        if (! empty($data['email'])) {
            $data['email'] = strtolower(trim($data['email']));
        }
        // Kiriman sama dari nomor yang sama dalam sehari tidak
        // menumpuk baris baru di panel admin.
        $duplicate = Enquiry::query()
            ->where('phone', $data['phone'])
            ->where('membership_package_id', $data['membership_package_id'] ?? null)
            ->where('created_at', '>=', now()->subDay())
            ->exists();
        if (! $duplicate) {
            Enquiry::create($data + ['status' => 'new']);
        }

        return back()->with('sukses', 'Terima kasih, pertanyaanmu sudah kami terima. Admin akan menghubungi lewat WhatsApp.');
    }
}

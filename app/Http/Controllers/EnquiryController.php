<?php

namespace App\Http\Controllers;

use App\Models\Enquiry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class EnquiryController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'membership_package_id' => ['nullable', 'exists:membership_packages,id'],
            'message' => ['nullable', 'string', 'max:1000'],
        ]);

        Enquiry::create($data + ['status' => 'new']);

        return back()->with('sukses', 'Terima kasih, pertanyaanmu sudah kami terima. Admin akan menghubungi lewat WhatsApp.');
    }
}

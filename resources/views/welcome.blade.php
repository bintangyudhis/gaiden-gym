<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Gaiden Gym</title>
    <style>
        body { margin:0; font-family: ui-sans-system, system-ui, sans-serif; background:#111; color:#f5f5f0; }
        header, main, footer { max-width: 960px; margin: 0 auto; padding: 24px 20px; }
        header { display:flex; justify-content:space-between; align-items:center; }
        a { color:#b7e04a; }
        .hero { padding: 48px 0 24px; }
        .hero h1 { font-size: clamp(32px, 6vw, 56px); line-height:1.05; margin:0 0 12px; }
        .hero p { color:#c9c9c2; max-width: 560px; }
        h2 { margin-top: 40px; }
        .grid { display:grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap:16px; }
        .card { background:#1c1c1a; border:1px solid #333; border-radius:12px; padding:18px; }
        .price { font-size:24px; font-weight:700; color:#b7e04a; }
        table { width:100%; border-collapse:collapse; }
        td, th { padding:10px 8px; border-bottom:1px solid #333; text-align:left; }
        form { display:grid; gap:12px; max-width:520px; }
        label { display:grid; gap:6px; }
        input, select, textarea { padding:10px 12px; border-radius:8px; border:1px solid #444; background:#1c1c1a; color:#f5f5f0; }
        button { padding:12px; border:0; border-radius:8px; background:#b7e04a; color:#111; font-weight:700; cursor:pointer; }
        .sukses { background:#23330f; border:1px solid #b7e04a; padding:12px; border-radius:8px; }
        .error { color:#ff9c9c; font-size:14px; }
        footer { color:#999; font-size:14px; }
    </style>
</head>
<body>
<header>
    <strong>Gaiden Gym</strong>
    <a href="/admin">Masuk admin</a>
</header>
<main>
    <section class="hero">
        <h1>Latihan rutin, progres tercatat.</h1>
        <p>Gaiden Gym adalah contoh website gym dengan paket membership, jadwal kelas, dan trainer. Nama, harga, dan jadwal di halaman ini data contoh dan wajib diganti pemilik gym.</p>
    </section>

    <h2>Paket membership</h2>
    <div class="grid">
        @forelse ($packages as $package)
            <article class="card">
                <h3>{{ $package->name }}</h3>
                <p>{{ $package->description }}</p>
                <p class="price">Rp{{ number_format($package->price, 0, ',', '.') }}</p>
                <p>{{ $package->duration_days }} hari</p>
            </article>
        @empty
            <p>Paket belum tersedia.</p>
        @endforelse
    </div>

    <h2>Jadwal kelas</h2>
    <table>
        <thead><tr><th>Hari</th><th>Kelas</th><th>Jam</th><th>Trainer</th></tr></thead>
        <tbody>
        @forelse ($classes as $class)
            <tr>
                <td>{{ $class->dayName() }}</td>
                <td>{{ $class->name }}</td>
                <td>{{ substr($class->starts_at, 0, 5) }} sampai {{ substr($class->ends_at, 0, 5) }}</td>
                <td>{{ $class->trainer?->name ?? '-' }}</td>
            </tr>
        @empty
            <tr><td colspan="4">Jadwal belum tersedia.</td></tr>
        @endforelse
        </tbody>
    </table>

    <h2>Trainer</h2>
    <div class="grid">
        @foreach ($trainers as $trainer)
            <article class="card">
                <h3>{{ $trainer->name }}</h3>
                <p>{{ $trainer->specialty }}</p>
            </article>
        @endforeach
    </div>

    <h2>Tanya paket</h2>
    @if (session('sukses'))
        <p class="sukses">{{ session('sukses') }}</p>
    @endif
    <form method="post" action="{{ route('enquiry.store') }}">
        @csrf
        <input name="website" tabindex="-1" autocomplete="off" aria-hidden="true" style="position:absolute;left:-9999px;width:1px;height:1px;opacity:0">
        <label>Nama <input name="name" placeholder="Nama" value="{{ old('name') }}" required></label>
        @error('name')<span class="error">{{ $message }}</span>@enderror
        <label>Nomor WhatsApp <input name="phone" placeholder="Nomor WhatsApp" value="{{ old('phone') }}" required></label>
        @error('phone')<span class="error">{{ $message }}</span>@enderror
        <label>Email (boleh kosong) <input name="email" type="email" placeholder="Email (boleh kosong)" value="{{ old('email') }}"></label>
        <label>Paket yang diminati <select name="membership_package_id">
            <option value="">Pilih paket yang diminati</option>
            @foreach ($packages as $package)
                <option value="{{ $package->id }}">{{ $package->name }}</option>
            @endforeach
        </select></label>
        <label>Pesan <textarea name="message" placeholder="Pesan" rows="3">{{ old('message') }}</textarea></label>
        <button type="submit">Kirim pertanyaan</button>
    </form>
</main>
<footer>Gaiden Gym, contoh website dan sistem manajemen gym.</footer>
</body>
</html>

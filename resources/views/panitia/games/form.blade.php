@extends('layouts.panitia')

@section('title', $game->exists ? 'Ubah game' : 'Game baru')

@section('content')
<section class="bg-brand-card border border-white/5 rounded-2xl p-6 max-w-3xl">
    <h1 class="font-gaming text-2xl mb-6">{{ $game->exists ? 'UBAH GAME' : 'GAME BARU' }}</h1>
    @if ($errors->any())
        <div class="mb-4 rounded-xl border border-red-400/40 bg-red-500/10 px-4 py-3 text-sm text-red-200">
            <p class="font-semibold mb-1">Data belum tersimpan:</p>
            <ul class="list-disc pl-5 space-y-1">
                @foreach ($errors->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    @endif
    <form
        method="POST"
        action="{{ $game->exists ? route('panitia.games.update', $game) : route('panitia.games.store') }}"
        enctype="multipart/form-data"
        class="space-y-4"
        data-confirm-title="{{ $game->exists ? 'Ubah game' : 'Simpan game baru' }}"
        data-confirm="{{ $game->exists ? 'Perubahan data game akan disimpan. Lanjutkan?' : 'Game baru akan dibuat dan bisa dipakai di jadwal. Lanjutkan?' }}"
        data-confirm-action="{{ $game->exists ? 'Ya, simpan perubahan' : 'Ya, buat game' }}"
    >
        @csrf
        @if ($game->exists)
            @method('PUT')
        @endif
        <div>
            <label class="text-xs text-gray-500">Nama game</label>
            <input name="name" value="{{ old('name', $game->name) }}" required>
        </div>
        <label class="text-xs text-gray-400 flex items-center gap-2"><input type="checkbox" name="is_active" value="1" class="w-4" @checked(old('is_active', $game->is_active ?? true))> Game aktif</label>
        <div>
            <label class="text-xs text-gray-500">Format</label>
            <select name="format">
                <option value="head_to_head" @selected(old('format', $game->format) === 'head_to_head')>Head-to-head / gugur</option>
                <option value="round_robin" @selected(old('format', $game->format) === 'round_robin')>Round robin</option>
                <option value="heat" @selected(old('format', $game->format) === 'heat')>Lomba bersama</option>
            </select>
        </div>
        <label class="text-xs text-gray-400 flex items-center gap-2"><input type="checkbox" name="requires_roster" id="requires_roster" value="1" class="w-4" @checked(old('requires_roster', $game->requires_roster))> Perlu roster (muncul di menu Pilih roster)</label>
        <div id="roster-limits" class="grid md:grid-cols-2 gap-4 {{ old('requires_roster', $game->requires_roster) ? '' : 'hidden' }}">
            <div>
                <label class="text-xs text-gray-500">Minimum roster</label>
                <input type="number" name="roster_min" value="{{ old('roster_min', $game->roster_min ?? 1) }}" min="0" max="50">
                <p class="text-[11px] text-gray-500 mt-1">Jumlah pemain paling sedikit yang wajib dipilih.</p>
            </div>
            <div>
                <label class="text-xs text-gray-500">Maximum roster</label>
                <input type="number" name="roster_max" value="{{ old('roster_max', $game->roster_max ?? 11) }}" min="1" max="50">
                <p class="text-[11px] text-gray-500 mt-1">Jumlah pemain paling banyak yang boleh dipilih.</p>
            </div>
        </div>
        <label class="text-xs text-gray-400 flex items-center gap-2"><input type="checkbox" name="uses_period_score" value="1" class="w-4" @checked(old('uses_period_score', $game->uses_period_score))> Pakai skor babak</label>
        <div class="grid md:grid-cols-3 gap-4">
            <div><label class="text-xs text-gray-500">Label babak</label><input name="period_label" value="{{ old('period_label', $game->period_label) }}" placeholder="Babak / Set"></div>
            <div><label class="text-xs text-gray-500">Jumlah babak</label><input type="number" name="period_count_default" value="{{ old('period_count_default', $game->period_count_default) }}" min="1" max="9"></div>
            <div>
                <label class="text-xs text-gray-500">Mode skor</label>
                <select name="score_mode">
                    <option value="aggregate" @selected(old('score_mode', $game->score_mode) === 'aggregate')>Akumulasi</option>
                    <option value="sets" @selected(old('score_mode', $game->score_mode) === 'sets')>Set dimenangkan</option>
                </select>
            </div>
        </div>
        <div>
            <label class="text-xs text-gray-500">Jumlah tim per sesi (lomba bersama)</label>
            <input type="number" name="heat_size" value="{{ old('heat_size', $game->heat_size) }}" min="2" max="16">
        </div>
        <div>
            <label class="text-xs text-gray-500">Peraturan</label>
            <textarea name="rules_html" id="rules_html" rows="8">{{ old('rules_html', $game->rules_html) }}</textarea>
            <p class="text-[11px] text-gray-500 mt-2">Isi peraturan dengan editor HTML. Tampil di halaman games publik.</p>
        </div>
        <div>
            <label class="text-xs text-gray-500">Banner game</label>
            <input type="file" name="banner" accept="image/jpeg,image/png,image/webp,video/mp4,video/webm">
            <p class="text-[11px] text-gray-500 mt-2">Gambar 1280 × 720 (16:9) JPG/PNG/WebP, atau video pendek MP4/WebM. Maks 10 MB. Video diputar otomatis (mute + loop) di halaman Games.</p>
            @error('banner')
                <p class="text-xs text-red-400 mt-1">{{ $message }}</p>
            @enderror
            @if ($game->bannerUrl())
                @if ($game->bannerIsVideo())
                    <video class="mt-3 w-full h-40 object-cover rounded-xl border border-brand-gold/40 bg-black" src="{{ $game->bannerUrl() }}" muted loop playsinline controls preload="metadata"></video>
                @else
                    <img src="{{ $game->bannerUrl() }}" alt="Banner {{ $game->name }}" class="mt-3 w-full h-40 object-cover rounded-xl border border-brand-gold/40">
                @endif
            @endif
        </div>
        <div>
            <label class="text-xs text-gray-500">Gambar peraturan</label>
            <input type="file" name="rule_images[]" accept="image/jpeg,image/png,image/webp" multiple>
            <p class="text-[11px] text-gray-500 mt-2">Bisa beberapa file (maks 8 sekaligus). Tampil di bawah deskripsi peraturan, terpisah dari banner. JPG/PNG/WebP, maks 5 MB per foto.</p>
        </div>
        <button class="px-5 py-2 rounded-full bg-gradient-to-r from-brand-purple to-brand-cyan text-sm font-semibold">Simpan game</button>
    </form>

    @if ($game->exists && $game->ruleImages->isNotEmpty())
        <div class="mt-6">
            <p class="text-xs text-gray-500 mb-3">Gambar peraturan tersimpan</p>
            <div class="grid sm:grid-cols-2 gap-3">
                @foreach ($game->ruleImages as $image)
                    <div class="rounded-xl border border-white/10 overflow-hidden bg-black/20">
                        <img src="{{ $image->url() }}" alt="Gambar peraturan {{ $game->name }}" class="w-full h-36 object-cover">
                        <form method="POST" action="{{ route('panitia.games.rule-images.destroy', [$game, $image]) }}" class="p-2 text-right" data-confirm-title="Hapus gambar" data-confirm="Gambar peraturan ini akan dihapus. Lanjutkan?" data-confirm-action="Ya, hapus" data-confirm-tone="danger">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-xs text-red-400 hover:text-red-300">Hapus</button>
                        </form>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</section>
@endsection

@section('scripts')
<script src="https://cdn.jsdelivr.net/npm/tinymce@6.8.4/tinymce.min.js" referrerpolicy="origin"></script>
<script>
    tinymce.init({
        selector: '#rules_html',
        height: 320,
        menubar: false,
        plugins: 'lists link table',
        toolbar: 'bold italic underline | bullist numlist | table | link | removeformat',
        table_toolbar: 'tableprops tabledelete | tableinsertrowbefore tableinsertrowafter tabledeleterow | tableinsertcolbefore tableinsertcolafter tabledeletecol',
        table_default_attributes: { border: '0' },
        table_default_styles: { width: '100%' },
        skin: 'oxide-dark',
        content_css: 'dark',
        branding: false
    });
    document.querySelector('form').addEventListener('submit', function () { tinymce.triggerSave(); });

    const rosterToggle = document.getElementById('requires_roster');
    const rosterLimits = document.getElementById('roster-limits');
    function syncRosterLimits() {
        if (!rosterToggle || !rosterLimits) return;
        rosterLimits.classList.toggle('hidden', !rosterToggle.checked);
    }
    rosterToggle?.addEventListener('change', syncRosterLimits);
    syncRosterLimits();
</script>
@endsection

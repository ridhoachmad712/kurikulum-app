@extends('layouts.app')
@section('title','Penugasan Dosen ke Mata Kuliah')
@section('content')

<x-page-header title="Penugasan Dosen" subtitle="Tugaskan dosen ke mata kuliah yang menjadi tanggung jawabnya"/>

<div class="mb-5 flex items-center justify-between gap-3 flex-wrap">
    <div class="flex gap-2 flex-wrap">
        <a href="{{ route('admin.penugasan.index') }}"
           class="px-4 py-2 text-sm font-medium rounded-lg {{ !request('semester') ? 'bg-gray-700 text-white' : 'bg-white border text-gray-600 hover:bg-gray-50' }}">
            Semua
        </a>
        @for($s=1;$s<=8;$s++)
        <a href="{{ route('admin.penugasan.index', ['semester'=>$s]) }}"
           class="px-3 py-2 text-sm font-medium rounded-lg {{ request('semester')==$s ? 'bg-gray-700 text-white' : 'bg-white border text-gray-600 hover:bg-gray-50' }}">
            Smt {{ $s }}
        </a>
        @endfor
    </div>
    <x-search-input placeholder="Cari kode atau nama MK..." />
</div>
@if(request('search'))
<p class="text-xs text-gray-500 mb-3">Hasil untuk <strong>"{{ request('search') }}"</strong></p>
@endif

<div class="bg-blue-50 border border-blue-100 rounded-lg px-4 py-2.5 mb-5 text-xs text-blue-700 flex items-center gap-2">
    <svg class="w-4 h-4 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/></svg>
    Klik nama dosen untuk toggle penugasan. Dosen yang ditugaskan akan bertanggung jawab mengisi data MK tersebut.
</div>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <table class="min-w-full text-sm">
        <thead class="bg-gray-50 text-xs text-gray-500 uppercase tracking-wider">
            <tr>
                <th class="px-4 py-3 text-left w-28">Kode</th>
                <th class="px-4 py-3 text-left">Nama Mata Kuliah</th>
                <th class="px-3 py-3 text-center w-12">Smt</th>
                <th class="px-3 py-3 text-center w-20">CPMK</th>
                <th class="px-3 py-3 text-center w-24">Sub-CPMK</th>
                <th class="px-4 py-3 text-left">Dosen Ditugaskan</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-50">
            @forelse($mataKuliahs as $mk)
            <tr class="hover:bg-gray-50" id="row-mk-{{ $mk->id }}" data-toggle-url="{{ route('admin.penugasan.toggle', $mk) }}">
                <td class="px-4 py-3 font-mono text-gray-700 text-xs">{{ $mk->kode_rps }}</td>
                <td class="px-4 py-3 font-medium text-gray-800">{{ $mk->nama }}</td>
                <td class="px-3 py-3 text-center text-gray-500">{{ $mk->semester }}</td>
                <td class="px-3 py-3 text-center text-gray-500">{{ $mk->cpmks_count }}</td>
                <td class="px-3 py-3 text-center text-gray-500">{{ $mk->sub_cpmks_count }}</td>
                <td class="px-4 py-3">
                    <div class="flex flex-wrap gap-1.5 items-center" id="dosens-{{ $mk->id }}">
                        @foreach($mk->dosens as $d)
                        <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-gray-100 text-gray-800 rounded-full text-xs font-medium">
                            {{ $d->name }}
                            <button type="button" onclick="removeDosen({{ $mk->id }}, {{ $d->id }})"
                                title="Hapus penugasan"
                                class="ml-0.5 text-gray-400 hover:text-red-500 leading-none">&times;</button>
                        </span>
                        @endforeach
                        @if($mk->dosens->isEmpty())
                        <span id="no-dosen-{{ $mk->id }}" class="text-xs text-gray-300 italic">Belum ditugaskan</span>
                        @endif
                    </div>
                    {{-- Dropdown tambah dosen --}}
                    <div class="mt-1.5 flex items-center gap-2">
                        <select id="sel-{{ $mk->id }}"
                            class="border border-gray-200 rounded-lg text-xs px-2 py-1 focus:outline-none focus:ring-1 focus:ring-gray-400 max-w-xs">
                            <option value="">+ Tambah dosen...</option>
                            @foreach($dosens as $d)
                            <option value="{{ $d->id }}">{{ $d->name }}{{ $d->nip ? ' ('.$d->nip.')' : '' }}</option>
                            @endforeach
                        </select>
                        <button type="button" id="btn-add-{{ $mk->id }}" onclick="addDosen({{ $mk->id }})" class="btn-primary btn-sm">
                            Tugaskan
                        </button>
                    </div>
                    <p id="msg-{{ $mk->id }}" class="mt-1 text-xs hidden"></p>
                </td>
            </tr>
            @empty
            <tr><td colspan="6" class="p-0">
                <x-empty-state icon="folder" title="Belum ada mata kuliah"
                    subtitle="Tambahkan mata kuliah di menu Master terlebih dahulu sebelum melakukan penugasan dosen."/>
            </td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<script>
const CSRF = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';

function setFeedback(mkId, message, isError = false) {
    const el = document.getElementById('msg-' + mkId);
    if (!el) return;
    if (!message) {
        el.textContent = '';
        el.className = 'mt-1 text-xs hidden';
        return;
    }
    el.textContent = message;
    el.className = 'mt-1 text-xs ' + (isError ? 'text-red-600' : 'text-green-600');
}

async function removeDosen(mkId, userId) {
    await doToggle(mkId, userId, 'detach');
}

async function addDosen(mkId) {
    const sel = document.getElementById('sel-' + mkId);
    const btn = document.getElementById('btn-add-' + mkId);
    const userId = sel ? sel.value : '';
    if (!userId) {
        setFeedback(mkId, 'Pilih dosen terlebih dahulu.', true);
        return;
    }
    if (btn) btn.disabled = true;
    setFeedback(mkId, '');
    const ok = await doToggle(mkId, userId, 'attach');
    if (ok && sel) {
        sel.value = '';
    }
    if (btn) btn.disabled = false;
}

async function doToggle(mkId, userId, action = 'toggle') {
    const row = document.getElementById('row-mk-' + mkId);
    const url = row?.dataset.toggleUrl;
    if (!url) {
        setFeedback(mkId, 'URL penugasan tidak ditemukan.', true);
        return false;
    }

    try {
        const res = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': CSRF,
            },
            body: JSON.stringify({ user_id: Number(userId), action }),
        });

        let json = null;
        try {
            json = await res.json();
        } catch (_) {
            json = null;
        }

        if (!res.ok || !json || !json.ok) {
            const errMsg = res.status === 419
                ? 'Sesi kedaluwarsa. Silakan muat ulang halaman.'
                : (json?.message || `Gagal menyimpan penugasan (kode ${res.status}).`);
            setFeedback(mkId, errMsg, true);
            return false;
        }

        renderDosens(mkId, json.dosens);
        setFeedback(mkId, action === 'detach' ? 'Penugasan dihapus.' : 'Dosen berhasil ditugaskan.');
        setTimeout(() => setFeedback(mkId, ''), 2500);
        return true;
    } catch (err) {
        setFeedback(mkId, 'Terjadi gangguan jaringan. Silakan coba lagi.', true);
        return false;
    }
}

function renderDosens(mkId, dosens) {
    const container = document.getElementById('dosens-' + mkId);
    if (!container) return;
    container.innerHTML = '';
    if (!dosens || dosens.length === 0) {
        const empty = document.createElement('span');
        empty.className = 'text-xs text-gray-300 italic';
        empty.textContent = 'Belum ditugaskan';
        container.appendChild(empty);
        return;
    }
    dosens.forEach(d => {
        const span = document.createElement('span');
        span.className = 'inline-flex items-center gap-1 px-2.5 py-1 bg-gray-100 text-gray-800 rounded-full text-xs font-medium';
        span.appendChild(document.createTextNode(d.name + ' '));

        const btn = document.createElement('button');
        btn.type = 'button';
        btn.title = 'Hapus penugasan';
        btn.className = 'ml-0.5 text-gray-400 hover:text-red-500 leading-none';
        btn.textContent = '×';
        btn.addEventListener('click', () => removeDosen(mkId, d.id));

        span.appendChild(btn);
        container.appendChild(span);
    });
}
</script>
@endsection

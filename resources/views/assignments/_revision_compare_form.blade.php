{{-- Pemilih dua versi untuk dibandingkan (GET, tanpa @csrf).
     Variabel: $submission, $revisions (riwayat), opsional $selectedA / $selectedB (nomor versi).
     Tanpa pilihan, yang terpilih adalah dua versi terbaru. --}}
@php
    $sortedRevisions = $revisions->sortBy('version_number')->values();
    $countRevisions  = $sortedRevisions->count();
    $selA = $selectedA ?? ($countRevisions > 1 ? $sortedRevisions[$countRevisions - 2]->version_number : null);
    $selB = $selectedB ?? $sortedRevisions->last()?->version_number;
@endphp

@if ($countRevisions > 1)
    <form method="GET"
          action="{{ route('pengumpulan.revisi.bandingkan', $submission) }}"
          class="as-compare-form">
        <div class="as-compare-form__field">
            <label for="cmp-a-{{ $submission->id }}" class="mk-label">Versi pertama</label>
            <select id="cmp-a-{{ $submission->id }}" name="a" class="mk-input">
                @foreach ($sortedRevisions as $rev)
                    <option value="{{ $rev->version_number }}" @selected((int) $selA === (int) $rev->version_number)>
                        Versi {{ $rev->version_number }} &middot; {{ \App\Support\FormatTanggal::panjang($rev->submitted_at) }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="as-compare-form__field">
            <label for="cmp-b-{{ $submission->id }}" class="mk-label">Versi kedua</label>
            <select id="cmp-b-{{ $submission->id }}" name="b" class="mk-input">
                @foreach ($sortedRevisions as $rev)
                    <option value="{{ $rev->version_number }}" @selected((int) $selB === (int) $rev->version_number)>
                        Versi {{ $rev->version_number }} &middot; {{ \App\Support\FormatTanggal::panjang($rev->submitted_at) }}
                    </option>
                @endforeach
            </select>
        </div>

        <button type="submit" class="mk-btn-primary">Bandingkan</button>
    </form>
@endif

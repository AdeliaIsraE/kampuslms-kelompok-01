<?php

namespace App\Http\Controllers;

use App\Actions\SubmitAssignment;
use App\Http\Requests\StoreSubmissionRequest;
use App\Models\Assignment;
use App\Models\Submission;
use App\Models\SubmissionRevision;
use App\Support\FileSize;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class SubmissionController extends Controller
{
    private const DISK = 'local'; // storage/app/private

    /**
     * POST /mahasiswa/tugas/{assignment}/kumpul
     * Otorisasi + validasi di StoreSubmissionRequest, penyimpanan di
     * SubmitAssignment. Kumpul ulang menimpa pengumpulan lama.
     */
    public function store(StoreSubmissionRequest $request, Assignment $assignment, SubmitAssignment $submit)
    {
        $submit->handle(
            $assignment,
            $request->user(),
            $request->file('file'),
            $request->input('note'),
        );

        return back()->with('success', 'Tugas berhasil dikumpulkan.');
    }

    /**
     * GET /pengumpulan/{submission}/unduh
     * Pemilik, dosen pengampu, dan admin (SubmissionPolicy::view).
     */
    public function download(Submission $submission)
    {
        Gate::authorize('view', $submission);

        $disk = Storage::disk(self::DISK);

        abort_unless($disk->exists($submission->file_path), 404, 'Berkas tidak ditemukan di server.');

        // download() = selalu sebagai lampiran; nosniff mencegah browser
        // menebak ulang tipe berkas.
        return $disk->download(
            $submission->file_path,
            $submission->original_name,
            ['X-Content-Type-Options' => 'nosniff']
        );
    }

    /**
     * GET /pengumpulan/{submission}/revisi/{revision}/unduh
     * Berkas versi lama. Aturan akses sama dengan versi terbaru:
     * pemilik, dosen pengampu, dan admin (SubmissionPolicy::view).
     */
    public function downloadRevision(Submission $submission, SubmissionRevision $revision)
    {
        Gate::authorize('view', $submission);

        // Cegah akses silang: revisi harus milik submission yang diotorisasi.
        // Tanpa ini, pemilik submission A bisa meminta revisi submission B.
        abort_unless($revision->submission_id === $submission->id, 404);

        $disk = Storage::disk(self::DISK);

        abort_unless($disk->exists($revision->file_path), 404, 'Berkas tidak ditemukan di server.');

        return $disk->download(
            $revision->file_path,
            $revision->original_name,
            ['X-Content-Type-Options' => 'nosniff']
        );
    }

    /**
     * GET /pengumpulan/{submission}/revisi/bandingkan?a=<versi>&b=<versi>
     * Menampilkan dua versi pengumpulan berdampingan. Tanpa parameter, yang
     * dibandingkan adalah dua versi terbaru. Aturan akses sama dengan unduh:
     * pemilik, dosen pengampu, dan admin (SubmissionPolicy::view).
     */
    public function compareRevisions(Request $request, Submission $submission)
    {
        Gate::authorize('view', $submission);

        $revisions = $submission->revisions()->orderBy('version_number')->get();

        // Default: dua versi terbaru (null bila revisi kurang dari dua).
        $defaultA = $revisions->count() > 1 ? $revisions[$revisions->count() - 2] : null;
        $defaultB = $revisions->last();

        // Versi dicari HANYA di antara revisi milik submission ini, jadi nomor
        // versi dari pengumpulan lain tidak pernah bisa dibuka lewat URL ini.
        $pick = function (string $key, ?SubmissionRevision $default) use ($request, $revisions) {
            $value = $request->query($key);

            if ($value === null || $value === '') {
                return $default;
            }

            abort_unless(is_string($value) && ctype_digit($value), 404);

            $found = $revisions->firstWhere('version_number', (int) $value);
            abort_if($found === null, 404, 'Versi tidak ditemukan.');

            return $found;
        };

        $a = $pick('a', $defaultA);
        $b = $pick('b', $defaultB);

        $bisaDibandingkan = $a !== null && $b !== null && ! $a->is($b);

        $beda = [];
        $selisihUkuran = null;
        $selang = null;

        if ($bisaDibandingkan) {
            $beda = [
                'nama'    => $a->original_name !== $b->original_name,
                'ukuran'  => (int) $a->file_size !== (int) $b->file_size,
                'status'  => (bool) $a->is_late !== (bool) $b->is_late,
                'catatan' => trim((string) $a->note) !== trim((string) $b->note),
            ];

            if ($a->file_size !== null && $b->file_size !== null) {
                $delta = (int) $b->file_size - (int) $a->file_size;
                $selisihUkuran = $delta === 0
                    ? 'sama besar'
                    : ($delta > 0 ? '+' : '-') . FileSize::format(abs($delta));
            }

            $selang = $this->formatSelang(abs($b->submitted_at->getTimestamp() - $a->submitted_at->getTimestamp()));
        }

        return view('assignments.revisions-compare', [
            'submission'       => $submission,
            'assignment'       => $submission->assignment,
            'revisions'        => $revisions,
            'a'                => $a,
            'b'                => $b,
            'bisaDibandingkan' => $bisaDibandingkan,
            'beda'             => $beda,
            'selisihUkuran'    => $selisihUkuran,
            'selang'           => $selang,
            'role'             => $request->user()->role,
        ]);
    }

    /**
     * Selang waktu dalam bahasa Indonesia ("2 hari 3 jam", "5 menit").
     * Ditulis sendiri karena locale aplikasi en, sehingga diffForHumans()
     * akan menghasilkan teks Inggris di tengah kalimat Indonesia.
     */
    private function formatSelang(int $detik): string
    {
        if ($detik < 60) {
            return 'kurang dari 1 menit';
        }

        $bagian = [];

        foreach (['hari' => 86400, 'jam' => 3600, 'menit' => 60] as $satuan => $dtk) {
            $jumlah = intdiv($detik, $dtk);
            $detik -= $jumlah * $dtk;

            if ($jumlah > 0) {
                $bagian[] = "{$jumlah} {$satuan}";
            }
        }

        // Dua satuan terbesar sudah cukup ("2 hari 3 jam").
        return implode(' ', array_slice($bagian, 0, 2));
    }
}

<?php

namespace App\Http\Controllers\TallyPro;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\TallyEntry;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TallyInputController extends Controller
{
    /**
     * Menampilkan halaman Input Tally.
     * Menggantikan "Input Tally Produksi v.3" di Apps Script lama.
     *
     * Data di layar masih sementara sampai pegawai menekan
     * "Simpan ke Database" (lihat store()).
     */
    public function index(): View
    {
        $products = Product::query()
            ->active()
            ->orderBy('category')
            ->orderBy('display_order')
            ->get(['id', 'code', 'name', 'default_ekor', 'category'])
            ->map(fn (Product $p) => [
                'code'         => $p->code,
                'name'         => $p->name,
                'default_ekor' => $p->default_ekor,
            ])
            ->values();

        return view('tally-pro.input', [
            'products' => $products,
        ]);
    }

    /**
     * Menyimpan isi tabel Input Tally ke database (arsip).
     * Semua baris masuk, atau tidak ada yang masuk.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'submission_uuid'   => ['required', 'uuid'],
            'entries'           => ['required', 'array', 'min:1', 'max:2000'],
            'entries.*.tanggal' => ['required', 'date_format:Y-m-d'],
            'entries.*.kode'    => ['required', 'string', 'max:255'],
            'entries.*.ekor'    => ['required', 'integer', 'min:1', 'max:1000000'],
            'entries.*.berat'   => ['required', 'numeric', 'gt:0', 'max:999999'],
        ], [
            'entries.*.tanggal.*' => 'Baris :position: tanggal tidak valid.',
            'entries.*.kode.*'    => 'Baris :position: kode produk tidak valid.',
            'entries.*.ekor.*'    => 'Baris :position: ekor harus bilangan bulat minimal 1.',
            'entries.*.berat.*'   => 'Baris :position: berat harus lebih dari 0.',
        ]);

        $uuid    = $data['submission_uuid'];
        $entries = array_values($data['entries']);

        // Kiriman yang sama dikirim ulang (misal koneksi putus)
        if (TallyEntry::where('submission_uuid', $uuid)->exists()) {
            return $this->sudahTersimpan($uuid, count($entries));
        }

        $products = Product::query()
            ->active()
            ->whereIn('code', array_column($entries, 'kode'))
            ->get(['id', 'code', 'name'])
            ->keyBy('code');

        $userId = $request->user('tally')->id;
        $rows   = [];

        foreach ($entries as $i => $entry) {
            $product = $products->get($entry['kode']);

            if (! $product) {
                throw ValidationException::withMessages([
                    "entries.$i.kode" => 'Baris ' . ($i + 1) . ": kode \"{$entry['kode']}\" tidak ada di master produk.",
                ]);
            }

            $rows[] = [
                'submission_uuid' => $uuid,
                'baris_ke'        => $i + 1,
                'tanggal'         => $entry['tanggal'],
                'product_id'      => $product->id,
                'kode'            => $product->code,
                'nama_produk'     => $product->name,
                'ekor'            => (int) $entry['ekor'],
                'berat'           => round((float) $entry['berat'], 1),
                'user_id'         => $userId,
            ];
        }

        try {
            DB::transaction(function () use ($rows) {
                foreach ($rows as $row) {
                    TallyEntry::create($row);
                }
            });
        } catch (UniqueConstraintViolationException $e) {
            // Dua request dengan uuid sama masuk bersamaan
            return $this->sudahTersimpan($uuid, count($rows));
        }

        return response()->json([
            'message' => count($rows) . ' baris berhasil disimpan.',
            'jumlah'  => count($rows),
        ], 201);
    }

    private function sudahTersimpan(string $uuid, int $jumlahDikirim): JsonResponse
    {
        $jumlah = TallyEntry::where('submission_uuid', $uuid)->count();

        // Jumlah baris beda berarti tabel di layar sudah berubah sejak kiriman
        // pertama - jangan dianggap sukses supaya datanya tidak hilang.
        if ($jumlah !== $jumlahDikirim) {
            return response()->json([
                'message' => "Kiriman ini sudah pernah tersimpan ($jumlah baris), tetapi isi tabel sekarang berbeda. Hubungi admin sebelum mengosongkan tabel.",
                'jumlah'  => $jumlah,
            ], 409);
        }

        return response()->json([
            'message' => "Data sudah tersimpan sebelumnya ($jumlah baris).",
            'jumlah'  => $jumlah,
        ]);
    }
}
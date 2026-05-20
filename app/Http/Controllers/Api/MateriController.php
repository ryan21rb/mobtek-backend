<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Materi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class MateriController extends Controller
{
    /**
     * 1. READ (GET) - Mengambil semua data materi
     */
    public function index()
    {
        $materi = Materi::all();
        return response()->json($materi, 200);
    }

    /**
     * 2. CREATE (POST) - Menyimpan data materi baru beserta file gambar
     */
    public function store(Request $request)
    {
        // Validasi input data dari Flutter (Sudah di-upgrade ke 10MB)
        $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:10240' 
        ]);

        $imagePath = null;
        // Jika ada file gambar yang diupload
        if ($request->hasFile('image')) {
            // Menyimpan file ke dalam folder storage/app/public/materi
            $imagePath = $request->file('image')->store('materi', 'public');
        }

        $materi = Materi::create([
            'title' => $request->title,
            'description' => $request->description,
            'image' => $imagePath
        ]);

        return response()->json($materi, 201);
    }

    /**
     * 3. UPDATE (PUT/PATCH) - Memperbarui data materi dan mengganti gambar lama
     */
    public function update(Request $request, $id)
    {
        $materi = Materi::find($id);

        if (!$materi) {
            return response()->json(['message' => 'Data materi tidak ditemukan'], 404);
        }

        // Validasi input pembaruan (Sudah di-upgrade ke 10MB juga agar sinkron saat edit)
        $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:10240'
        ]);

        // Pertahankan path gambar yang lama secara default
        $imagePath = $materi->image;

        // Jika user memilih/mengupload gambar baru lewat modal Flutter
        if ($request->hasFile('image')) {
            // Hapus gambar lama dari penyimpanan lokal server jika file lamanya ada
            if ($materi->image && Storage::disk('public')->exists($materi->image)) {
                Storage::disk('public')->delete($materi->image);
            }
            // Simpan gambar baru yang masuk
            $imagePath = $request->file('image')->store('materi', 'public');
        }

        // Update data di database
        $materi->update([
            'title' => $request->title,
            'description' => $request->description,
            'image' => $imagePath
        ]);

        return response()->json($materi, 200);
    }

    /**
     * 4. DELETE (DELETE) - Menghapus data materi beserta file gambarnya
     */
    public function destroy($id)
    {
        $materi = Materi::find($id);

        if (!$materi) {
            return response()->json(['message' => 'Data materi tidak ditemukan'], 404);
        }

        // Hapus file gambar dari folder penyimpanan sebelum menghapus baris data database
        if ($materi->image && Storage::disk('public')->exists($materi->image)) {
            Storage::disk('public')->delete($materi->image);
        }

        $materi->delete();

        return response()->json(['message' => 'Materi berhasil dihapus'], 200);
    }
}
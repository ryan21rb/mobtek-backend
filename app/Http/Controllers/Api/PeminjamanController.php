<?php

namespace App\Http\Controllers\Api; 

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use App\Models\User; // Ditambahkan untuk mengambil data user pertama

class PeminjamanController extends Controller
{
    // GET /api/peminjaman -> Ambil data transaksi peminjaman (Sudah di-join)
    public function index()
    {
        try {
            $peminjaman = DB::table('peminjamans')
                ->join('users', 'peminjamans.user_id', '=', 'users.id')
                ->join('materis', 'peminjamans.materi_id', '=', 'materis.id') 
                ->select(
                    'peminjamans.id as id',
                    'materis.title as book_title',        
                    'users.name as user_name',            
                    'peminjamans.tanggal_pinjam as date',  
                    'peminjamans.status as status'        
                )
                ->orderBy('peminjamans.id', 'desc')
                ->get();

            return response()->json($peminjaman, 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Gagal mengambil data peminjaman: ' . $e->getMessage()
            ], 500);
        }
    }

    // POST /api/peminjaman -> Menangani klik "Pinjam" dari Flutter
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'materi_id' => 'required|exists:materis,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'fail',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            // Ambil id user pertama di DB sebagai penanggung jawab peminjaman
            $user = User::first();
            if (!$user) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Data user kosong di database. Buat user terlebih dahulu!'
                ], 400);
            }

            // Validasi: Cek apakah buku ini sudah dipinjam dan belum dikembalikan oleh user ini
            $isExist = DB::table('peminjamans')
                ->where('user_id', $user->id)
                ->where('materi_id', $request->materi_id)
                ->where('status', 'Dipinjam')
                ->exists();

            if ($isExist) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Buku ini sedang kamu pinjam.'
                ], 400);
            }

            // Insert ke database MySQL
            DB::table('peminjamans')->insert([
                'user_id' => $user->id,
                'materi_id' => $request->materi_id,
                'tanggal_pinjam' => now(),
                'status' => 'Dipinjam',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return response()->json([
                'status' => 'success',
                'message' => 'Buku Berhasil Dipinjam!'
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Gagal memproses peminjaman: ' . $e->getMessage()
            ], 500);
        }
    }

    // POST /api/kembalikan -> Menangani klik "Kembalikan" dari Flutter
    public function kembalikan(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'materi_id' => 'required|exists:materis,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'fail',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $user = User::first();
            
            // Cari data peminjaman yang masih berstatus 'Dipinjam' untuk diubah ke 'Kembali'
            $affected = DB::table('peminjamans')
                ->where('user_id', $user->id)
                ->where('materi_id', $request->materi_id)
                ->where('status', 'Dipinjam')
                ->update([
                    'status' => 'Kembali',
                    'updated_at' => now()
                ]);

            if ($affected === 0) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Data peminjaman aktif tidak ditemukan.'
                ], 404);
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Buku berhasil dikembalikan.'
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Gagal mengembalikan buku: ' . $e->getMessage()
            ], 500);
        }
    }

    // PUT /api/peminjaman/{id}/status -> Mengubah status pinjam (Dipinjam <-> Kembali) via Admin Dashboard
    public function updateStatus(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'status' => 'required|in:Dipinjam,Kembali'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'fail',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $updated = DB::table('peminjamans')
                ->where('id', $id)
                ->update([
                    'status' => $request->status,
                    'updated_at' => now()
                ]);

            if ($updated === 0) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Data tidak ditemukan atau status tidak berubah'
                ], 404);
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Status peminjaman berhasil diperbarui'
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Gagal memperbarui status: ' . $e->getMessage()
            ], 500);
        }
    }
}
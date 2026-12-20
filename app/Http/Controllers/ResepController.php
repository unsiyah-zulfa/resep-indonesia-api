<?php

namespace App\Http\Controllers;

use App\Models\Resep;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ResepController extends Controller
{
    // GET /api/resep
    public function index(Request $request)
    {
        if ($request->has('min_loves') && !is_numeric($request->min_loves)) {
            return response()->json([
                'success' => false,
                'message' => 'Parameter min_loves harus berupa angka'
            ], 400);
        }

        $query = Resep::query()->select('id', 'title', 'category', 'loves');

        if ($request->has('kategori')) {
            $query->where('category', 'like', '%' . $request->kategori . '%');
        }

        if ($request->has('cari')) {
            $query->where('title', 'like', '%' . $request->cari . '%');
        }

        if ($request->has('min_loves')) {
            $query->where('loves', '>=', $request->min_loves);
        }

        $data = $query->paginate(10);

        return response()->json([
            'success' => true,
            'data' => $data
        ], 200);
    }

    // GET /api/resep/{id}
    public function show($id)
    {
        $resep = Resep::find($id);

        if (!$resep) {
            return $this->notFound();
        }

        return response()->json([
            'success' => true,
            'data' => $resep
        ], 200);
    }

    // POST /api/resep
    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'ingredients' => 'required|string',
            'steps' => 'required|string',
            'category' => 'nullable|string',
            'url' => 'nullable|string',
        ]);

        // Resep dimiliki user yang sedang login
        $validated['user_id'] = Auth::guard('api')->id();

        $resep = Resep::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Resep berhasil ditambahkan',
            'data' => $resep
        ], 201);
    }

    // PUT /api/resep/{id}
    public function update(Request $request, $id)
    {
        $resep = Resep::find($id);

        if (!$resep) {
            return $this->notFound();
        }

        if (!$this->isOwner($resep)) {
            return $this->forbidden('Anda tidak berhak mengubah resep ini');
        }

        $validated = $request->validate([
            'title' => 'sometimes|string|max:255',
            'ingredients' => 'sometimes|string',
            'steps' => 'sometimes|string',
            'category' => 'nullable|string',
            'url' => 'nullable|string',
        ]);

        $resep->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Resep berhasil diupdate',
            'data' => $resep
        ], 200);
    }

    // DELETE /api/resep/{id}
    public function destroy($id)
    {
        $resep = Resep::find($id);

        if (!$resep) {
            return $this->notFound();
        }

        if (!$this->isOwner($resep)) {
            return $this->forbidden('Anda tidak berhak menghapus resep ini');
        }

        $resep->delete();

        return response()->json([
            'success' => true,
            'message' => 'Resep berhasil dihapus'
        ], 200);
    }

    /** Hanya pemilik yang boleh ubah/hapus. Resep bawaan (user_id kosong) dikunci. */
    private function isOwner(Resep $resep): bool
    {
        return $resep->user_id !== null
            && (int) $resep->user_id === (int) Auth::guard('api')->id();
    }

    private function notFound()
    {
        return response()->json([
            'success' => false,
            'message' => 'Resep tidak ditemukan'
        ], 404);
    }

    private function forbidden(string $message)
    {
        return response()->json([
            'success' => false,
            'message' => $message
        ], 403);
    }
}
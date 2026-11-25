<?php

namespace App\Http\Middleware;

use App\Models\Coach;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class EnsureApprovedCoach
{
    public function handle(Request $request, Closure $next): Response
    {
        $akun = $request->user();

        if (!$akun) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak terautentikasi.',
            ], 401);
        }

        $query = Coach::query();
        if (Schema::hasColumn('coaches', 'id_akun')) {
            $query->where('id_akun', $akun->id_akun);
        } elseif (Schema::hasColumn('coaches', 'user_id')) {
            $query->where('user_id', $akun->id_akun);
        } elseif (Schema::hasColumn('coaches', 'akun_id')) {
            $query->where('akun_id', $akun->id_akun);
        } else {
            $query->where('email', $akun->email);
        }

        $coach = $query->first();

        if (!$coach) {
            return response()->json([
                'success' => false,
                'message' => 'Profil Coach tidak ditemukan untuk akun ini.',
            ], 403);
        }

        if (strtolower((string) $coach->status_verifikasi) !== 'approved') {
            return response()->json([
                'success' => false,
                'message' => 'Akun Coach Anda belum diverifikasi oleh Admin.',
            ], 403);
        }

        $request->attributes->set('coach', $coach);

        return $next($request);
    }
}
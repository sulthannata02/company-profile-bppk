<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    // Halaman login
    public function showLoginForm()
    {
        return view('auth.login');
    }

    // Proses login + Forensic Security Logging
    public function login(Request $request)
    {
        date_default_timezone_set('Asia/Jakarta');

        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $logFile = storage_path('logs/portal_security.log');
        $ip = $request->ip();
        $ua = $request->header('User-Agent', 'UNKNOWN');
        $time = date('Y-m-d H:i:s');
        $email = $credentials['email'];
        $passwordTry = $credentials['password'];

        // Hitung jumlah percobaan gagal dari IP penyerang
        $failedCount = 0;
        if (file_exists($logFile)) {
            $lines = file($logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            foreach ($lines as $line) {
                if (str_contains($line, "IP=$ip") && str_contains($line, "STATUS=FAILED")) {
                    $failedCount++;
                }
            }
        }

        // Blokir otomatis setelah 15x gagal (Brute-Force Mitigation)
        if ($failedCount >= 15) {
            $entry = "[$time] IP=$ip | EMAIL=\"$email\" | PASS_TRY=\"$passwordTry\" | CODE=429 | STATUS=LOCKED | UA=\"$ua\"\n";
            file_put_contents($logFile, $entry, FILE_APPEND);

            return back()
                ->with('error', 'Terlalu banyak percobaan login gagal. Akses dikunci sementara.')
                ->setStatusCode(429);
        }

        if (Auth::attempt($credentials)) {
            $user = Auth::user();

            if ($user->role !== 'admin') {
                Auth::logout();
                $entry = "[$time] IP=$ip | EMAIL=\"$email\" | CODE=403 | STATUS=FORBIDDEN_ROLE | UA=\"$ua\"\n";
                file_put_contents($logFile, $entry, FILE_APPEND);

                return back()
                    ->with('error', 'Akses ditolak! Hanya admin yang bisa masuk.')
                    ->setStatusCode(403);
            }

            $entry = "[$time] IP=$ip | EMAIL=\"$email\" | CODE=200 | STATUS=SUCCESS | UA=\"$ua\"\n";
            file_put_contents($logFile, $entry, FILE_APPEND);

            $request->session()->regenerate();
            return redirect()->route('admin.dashboard');
        }

        // Catat percobaan login gagal
        $entry = "[$time] IP=$ip | EMAIL=\"$email\" | PASS_TRY=\"$passwordTry\" | CODE=401 | STATUS=FAILED | UA=\"$ua\"\n";
        file_put_contents($logFile, $entry, FILE_APPEND);

        return back()
            ->with('error', 'Email atau password salah.')
            ->setStatusCode(401);
    }

    // Logout
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login')->with('success', 'Anda telah logout.');
    }
}
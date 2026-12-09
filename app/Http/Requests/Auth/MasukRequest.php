<?php

namespace App\Http\Requests\Auth;

use App\Support\NoHp;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MasukRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['no_hp' => NoHp::normalisasi($this->input('no_hp'))]);
    }

    public function rules(): array
    {
        return [
            'no_hp' => ['required', 'string', 'max:20'],
            'password' => ['required', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'no_hp.required' => 'Nomor HP wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ];
    }

    /**
     * Pesan gagal dibuat umum supaya tidak membocorkan nomor mana yang terdaftar.
     */
    public function autentikasi(): void
    {
        $this->pastikanTidakDibatasi();

        $kredensial = ['no_hp' => $this->input('no_hp'), 'password' => $this->input('password'), 'aktif' => true];

        if (! Auth::attempt($kredensial, $this->boolean('ingat'))) {
            RateLimiter::hit($this->kunciThrottle(), 60);

            throw ValidationException::withMessages(['no_hp' => 'Nomor HP atau password salah.']);
        }

        RateLimiter::clear($this->kunciThrottle());
    }

    private function pastikanTidakDibatasi(): void
    {
        if (! RateLimiter::tooManyAttempts($this->kunciThrottle(), 5)) {
            return;
        }

        event(new Lockout($this));

        $detik = RateLimiter::availableIn($this->kunciThrottle());

        throw ValidationException::withMessages([
            'no_hp' => "Terlalu banyak percobaan. Coba lagi dalam {$detik} detik.",
        ]);
    }

    private function kunciThrottle(): string
    {
        return Str::transliterate($this->input('no_hp').'|'.$this->ip());
    }
}

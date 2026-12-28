<?php

namespace App\Http\Requests;

use App\Models\AnggotaProyek;
use App\Models\Proyek;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAnggotaProyekRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $proyek = $this->route('proyek');

        return $proyek instanceof Proyek && ($this->user()?->can('kelolaProyek', $proyek) ?? false);
    }

    /**
     * Isi otomatis nama & email bila memilih akun pengguna terdaftar.
     */
    protected function prepareForValidation(): void
    {
        if (! $this->filled('user_id')) {
            return;
        }

        $akun = User::find((int) $this->input('user_id'));

        if ($akun === null) {
            return;
        }

        $tambahan = [];

        if (! $this->filled('nama')) {
            $tambahan['nama'] = $akun->name;
        }

        if (! $this->filled('email')) {
            $tambahan['email'] = $akun->email;
        }

        if ($tambahan !== []) {
            $this->merge($tambahan);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $proyek = $this->route('proyek');
        $proyekId = $proyek instanceof Proyek ? $proyek->id : (int) $proyek;
        $anggota = $this->route('anggota');
        $anggotaId = $anggota instanceof AnggotaProyek ? $anggota->id : null;

        return [
            'user_id' => [
                'nullable',
                'integer',
                'exists:users,id',
                Rule::unique('anggota_proyek', 'user_id')
                    ->where('proyek_id', $proyekId)
                    ->ignore($anggotaId),
            ],
            'nama' => ['required', 'string', 'max:255'],
            'peran' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'telepon' => ['nullable', 'string', 'max:50'],
            'biaya_harian' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
        ];
    }
}

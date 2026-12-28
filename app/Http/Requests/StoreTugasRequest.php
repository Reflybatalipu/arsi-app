<?php

namespace App\Http\Requests;

use App\Enums\Role;
use App\Models\Tugas;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class StoreTugasRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return Auth::user()?->role === Role::KetuaTingkat;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $tugas = $this->route('tugas');
        $tenggatTetap = $tugas instanceof Tugas
            && $tugas->tenggat !== null
            && $this->input('tenggat') === $tugas->tenggat->toDateString();

        return [
            'judul' => ['required', 'string', 'max:255'],
            'mata_kuliah' => ['nullable', 'string', 'max:255'],
            'dosen' => ['nullable', 'string', 'max:255'],
            'kelas' => ['nullable', 'string', 'max:100'],
            'deskripsi' => ['nullable', 'string'],
            'tenggat' => [
                'nullable',
                'date',
                Rule::when(! $tenggatTetap, ['after_or_equal:today']),
            ],
        ];
    }
}

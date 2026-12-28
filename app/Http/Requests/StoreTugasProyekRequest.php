<?php

namespace App\Http\Requests;

use App\Enums\Priority;
use App\Enums\StatusTugasProyek;
use App\Models\Proyek;
use App\Models\TugasProyek;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTugasProyekRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $proyek = $this->route('proyek');

        return $proyek instanceof Proyek && ($this->user()?->can('update', $proyek) ?? false);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $proyekId = $this->proyekId();

        return [
            'nama' => ['required', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string'],
            'induk_id' => [
                'nullable',
                'integer',
                Rule::exists('tugas_proyek', 'id')->where('proyek_id', $proyekId),
            ],
            'mulai' => ['nullable', 'date'],
            'durasi' => ['required', 'integer', 'min:1', 'max:365'],
            'prioritas' => ['required', Rule::enum(Priority::class)],
            'status' => ['nullable', Rule::enum(StatusTugasProyek::class)],
            'progres' => ['nullable', 'integer', 'between:0,100'],
            'warna' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'anggota' => ['nullable', 'array'],
            'anggota.*' => [
                'integer',
                Rule::exists('anggota_proyek', 'id')->where('proyek_id', $proyekId),
            ],
            'peran' => ['nullable', 'array'],
            'peran.*' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * Validasi tambahan: induk tidak boleh diri sendiri atau turunannya.
     */
    public function after(): array
    {
        return [
            function ($validator) {
                if (! $this->filled('induk_id') || $validator->errors()->has('induk_id')) {
                    return;
                }

                $tugas = $this->route('tugas');

                if (! $tugas instanceof TugasProyek) {
                    return;
                }

                $indukId = (int) $this->input('induk_id');

                if ($indukId === $tugas->id) {
                    $validator->errors()->add('induk_id', 'Tugas tidak dapat menjadi induk dirinya sendiri.');

                    return;
                }

                $turunan = $this->kumpulkanTurunan($tugas->id);

                if (in_array($indukId, $turunan, true)) {
                    $validator->errors()->add('induk_id', 'Sub-tugas tidak dapat dijadikan induk dari induknya.');
                }
            },
        ];
    }

    /**
     * Daftar id turunan (anak, cucu, dst.) dari sebuah tugas.
     *
     * @return array<int, int>
     */
    private function kumpulkanTurunan(int $akarId): array
    {
        $semua = TugasProyek::query()
            ->where('proyek_id', $this->proyekId())
            ->get(['id', 'induk_id']);

        $anakMap = [];

        foreach ($semua as $tugas) {
            if ($tugas->induk_id !== null) {
                $anakMap[(int) $tugas->induk_id][] = (int) $tugas->id;
            }
        }

        $hasil = [];
        $antrean = $anakMap[$akarId] ?? [];

        while ($antrean !== []) {
            $kini = array_shift($antrean);

            if (in_array($kini, $hasil, true)) {
                continue;
            }

            $hasil[] = $kini;

            foreach ($anakMap[$kini] ?? [] as $anakId) {
                $antrean[] = $anakId;
            }
        }

        return $hasil;
    }

    private function proyekId(): int
    {
        $proyek = $this->route('proyek');

        return $proyek instanceof Proyek ? $proyek->id : (int) $proyek;
    }
}

<?php

namespace App\Http\Requests;

use App\Enums\TipeKetergantungan;
use App\Models\Ketergantungan;
use App\Models\Proyek;
use App\Models\TugasProyek;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreKetergantunganRequest extends FormRequest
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
            'pendahulu_id' => [
                'required',
                'integer',
                Rule::exists('tugas_proyek', 'id')->where('proyek_id', $proyekId),
            ],
            'penerus_id' => [
                'required',
                'integer',
                'different:pendahulu_id',
                Rule::exists('tugas_proyek', 'id')->where('proyek_id', $proyekId),
            ],
            'tipe' => ['required', Rule::enum(TipeKetergantungan::class)],
            'jeda' => ['nullable', 'integer', 'min:-365', 'max:365'],
        ];
    }

    /**
     * Validasi tambahan: relasi induk/anak, duplikat, dan siklus.
     */
    public function after(): array
    {
        return [
            function ($validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $pendahuluId = (int) $this->input('pendahulu_id');
                $penerusId = (int) $this->input('penerus_id');
                $kodeDiabaikan = $this->ketergantunganDiubah()?->id;

                if ($this->adaRelasiIndukAnak($pendahuluId, $penerusId)) {
                    $validator->errors()->add(
                        'penerus_id',
                        'Tugas induk dan sub-tugasnya tidak dapat saling menjadi predecessor.',
                    );

                    return;
                }

                $duplikat = Ketergantungan::query()
                    ->where('proyek_id', $this->proyekId())
                    ->where('pendahulu_id', $pendahuluId)
                    ->where('penerus_id', $penerusId)
                    ->when($kodeDiabaikan, fn ($query) => $query->where('id', '!=', $kodeDiabaikan))
                    ->exists();

                if ($duplikat) {
                    $validator->errors()->add('penerus_id', 'Ketergantungan antara kedua tugas ini sudah ada.');

                    return;
                }

                if ($this->membentukSiklus($penerusId, $pendahuluId, $kodeDiabaikan)) {
                    $validator->errors()->add(
                        'penerus_id',
                        'Ketergantungan ini akan membentuk siklus antar tugas.',
                    );
                }
            },
        ];
    }

    private function proyekId(): int
    {
        $proyek = $this->route('proyek');

        return $proyek instanceof Proyek ? $proyek->id : (int) $proyek;
    }

    private function ketergantunganDiubah(): ?Ketergantungan
    {
        $ketergantungan = $this->route('ketergantungan');

        return $ketergantungan instanceof Ketergantungan ? $ketergantungan : null;
    }

    private function adaRelasiIndukAnak(int $a, int $b): bool
    {
        $indukMap = TugasProyek::query()
            ->where('proyek_id', $this->proyekId())
            ->pluck('induk_id', 'id');

        $adalahLeluhur = function (int $kandidat, int $node) use ($indukMap): bool {
            $kini = $indukMap[$node] ?? null;
            $dilalui = [];

            while ($kini !== null && ! in_array($kini, $dilalui, true)) {
                if ((int) $kini === $kandidat) {
                    return true;
                }

                $dilalui[] = (int) $kini;
                $kini = $indukMap[$kini] ?? null;
            }

            return false;
        };

        return $adalahLeluhur($a, $b) || $adalahLeluhur($b, $a);
    }

    private function membentukSiklus(int $dari, int $tujuan, ?int $kodeDiabaikan): bool
    {
        $dependensi = Ketergantungan::query()
            ->where('proyek_id', $this->proyekId())
            ->when($kodeDiabaikan, fn ($query) => $query->where('id', '!=', $kodeDiabaikan))
            ->get(['pendahulu_id', 'penerus_id']);

        $tetangga = [];

        foreach ($dependensi as $dep) {
            $tetangga[(int) $dep->pendahulu_id][] = (int) $dep->penerus_id;
        }

        $dikunjungi = [];
        $antrean = [$dari];

        while ($antrean !== []) {
            $kini = array_shift($antrean);

            if ($kini === $tujuan) {
                return true;
            }

            if (isset($dikunjungi[$kini])) {
                continue;
            }

            $dikunjungi[$kini] = true;

            foreach ($tetangga[$kini] ?? [] as $berikut) {
                $antrean[] = $berikut;
            }
        }

        return false;
    }
}

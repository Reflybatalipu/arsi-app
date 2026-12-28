@extends('layouts.app')

@section('title', 'Tambah Tugas Proyek')

@section('content')
    <div class="mx-auto max-w-3xl">
        <h1 class="mb-1 flex items-center gap-2 text-xl font-semibold">
            <x-fa name="plus" class="text-accent" />Tambah Tugas Proyek
        </h1>
        <p class="mb-4 text-sm text-ink-3">{{ $proyek->nama }}</p>

        <div class="card p-6">
            <form method="POST" action="{{ route('proyek.tugas.store', $proyek) }}" class="space-y-4">
                @csrf
                @include('proyek.tugas._form')

                <div class="flex gap-3 border-t border-line pt-4">
                    <button type="submit" class="btn btn-primary">
                        <x-fa name="floppy-disk" /> Simpan Tugas
                    </button>
                    <a href="{{ route('proyek.tugas.index', $proyek) }}" class="btn btn-secondary">
                        <x-fa name="xmark" /> Batal
                    </a>
                </div>
            </form>
        </div>
    </div>
@endsection

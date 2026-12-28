@extends('layouts.app')

@section('title', 'Tambah Anggota Tim')

@section('content')
    <div class="mx-auto max-w-2xl">
        <h1 class="mb-1 flex items-center gap-2 text-xl font-semibold">
            <x-fa name="user-plus" class="text-accent" />Tambah Anggota Tim
        </h1>
        <p class="mb-4 text-sm text-ink-3">{{ $proyek->nama }}</p>

        <div class="card p-6">
            <form method="POST" action="{{ route('proyek.anggota.store', $proyek) }}" class="space-y-4">
                @csrf
                @include('proyek.anggota._form')

                <div class="flex gap-3 border-t border-line pt-4">
                    <button type="submit" class="btn btn-primary">
                        <x-fa name="floppy-disk" /> Simpan Anggota
                    </button>
                    <a href="{{ route('proyek.anggota.index', $proyek) }}" class="btn btn-secondary">
                        <x-fa name="xmark" /> Batal
                    </a>
                </div>
            </form>
        </div>
    </div>
@endsection

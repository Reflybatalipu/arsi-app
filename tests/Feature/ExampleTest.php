<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('the application returns a successful response', function () {
    $response = $this->get('/');

    $response->assertStatus(200);
});

test('halaman tamu menampilkan identitas manajemen tugas berbahasa Indonesia dan mengarahkan pengguna login ke beranda', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('Manajemen Tugas')
        ->assertSee('Tugas Kuliah per Kelas')
        ->assertSee('Gantt, PERT')
        ->assertSee(route('login'), false)
        ->assertSee(route('register'), false);

    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/')
        ->assertRedirect(route('dashboard'));
});

<?php

use App\Models\User;

use function Pest\Laravel\actingAs;

test('school user renders top-bar navigation menu and no admin sidebar items', function () {
    $user = User::factory()->school()->create();

    actingAs($user);

    $response = $this->followingRedirects()->get('/dashboard');

    $response
        ->assertOk()
        ->assertSeeVolt('layout.navigation')
        ->assertSee('Dashboard')
        ->assertSee('Pengadaan')
        ->assertSee('Notifikasi')
        ->assertDontSee('Anak Perusahaan')
        ->assertDontSee('MANAJEMEN')
        ->assertDontSee('MASTER DATA');
});

test('school user renders navigation menu on procurement requests page', function () {
    $user = User::factory()->school()->create();

    actingAs($user);

    $response = $this->followingRedirects()->get('/procurement-requests');

    $response
        ->assertOk()
        ->assertSeeVolt('layout.navigation')
        ->assertSee('Dashboard')
        ->assertSee('Pengadaan')
        ->assertSee('Notifikasi');
});

test('admin user renders full internal sidebar menu on dashboard', function () {
    $user = User::factory()->admin()->create();

    actingAs($user);

    $response = $this->followingRedirects()->get('/dashboard');

    $response
        ->assertOk()
        ->assertSeeVolt('layout.navigation')
        ->assertSee('Dashboard')
        ->assertSee('Pengadaan')
        ->assertSee('Laporan')
        ->assertSee('Notifikasi')
        ->assertDontSee('Anak Perusahaan')
        ->assertDontSee('Kategori Paket')
        ->assertDontSee('Aturan Pajak');
});

test('superadmin user renders full internal sidebar menu on dashboard', function () {
    $user = User::factory()->superAdmin()->create();

    actingAs($user);

    $response = $this->followingRedirects()->get('/dashboard');

    $response
        ->assertOk()
        ->assertSeeVolt('layout.navigation')
        ->assertSee('MANAJEMEN')
        ->assertSee('Sekolah')
        ->assertSee('Anak Perusahaan')
        ->assertSee('Admin')
        ->assertSee('Kategori Paket')
        ->assertSee('Aturan Pajak');
});

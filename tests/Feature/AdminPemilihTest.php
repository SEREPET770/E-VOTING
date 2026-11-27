<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class AdminPemilihTest extends TestCase
{
    public function test_non_admin_cannot_access_manajemen_pemilih(): void
    {
        $pemilih = User::factory()->make([
            'id' => 10,
            'role' => 'pemilih',
        ]);

        $this->actingAs($pemilih)->get('/admin/pemilih')->assertForbidden();
    }

    public function test_admin_can_view_manajemen_pemilih_page(): void
    {
        $admin = User::factory()->make([
            'id' => 1,
            'name' => 'Ahmad Fauzan',
            'role' => 'admin',
        ]);

        $response = $this->actingAs($admin)->get('/admin/pemilih');

        $response->assertOk();
        $response->assertSee('Manajemen Pemilih');
        $response->assertSee('Semua Region');
        $response->assertSee('Regional 1 - Jakarta, Banten, dan Jawa Barat');
        $response->assertSee('Regional 3 - Jawa Timur');
        $response->assertSee('Regional Istimewa - Sumatera Selatan dan Nusa Tenggara Barat');
        $response->assertSee('Nadia Kusuma Putri');
        $response->assertDontSee('Status akun');
    }

    public function test_filter_region_filters_voters_by_university_region(): void
    {
        $admin = User::factory()->make([
            'id' => 1,
            'role' => 'admin',
        ]);

        // Regional 3 - Jawa Timur: ITS (Nadia Kusuma Putri) & UNAIR (Rizky Maulana)
        $response = $this->actingAs($admin)->get('/admin/pemilih?region=regional-3');

        $response->assertOk();
        $response->assertSee('Nadia Kusuma Putri');
        $response->assertSee('Rizky Maulana');
        $response->assertDontSee('Bagas Ramadhan'); // UGM (Regional 2)
        $response->assertDontSee('Dimas Saputra'); // UINAM (Regional 4)
        $response->assertDontSee('Hana Pertiwi');  // UNRAM (Regional Istimewa)
    }

    public function test_filter_status_memilih_and_search_work(): void
    {
        $admin = User::factory()->make([
            'id' => 1,
            'role' => 'admin',
        ]);

        $responseMemilih = $this->actingAs($admin)->get('/admin/pemilih?status_memilih=sudah');
        $responseMemilih->assertOk();
        $responseMemilih->assertSee('Bagas Ramadhan');
        $responseMemilih->assertDontSee('Nadia Kusuma Putri');

        $responseSearch = $this->actingAs($admin)->get('/admin/pemilih?q=Nadia');
        $responseSearch->assertOk();
        $responseSearch->assertSee('Nadia Kusuma Putri');
        $responseSearch->assertDontSee('Bagas Ramadhan');
    }

    public function test_admin_can_export_filtered_voters_csv(): void
    {
        $admin = User::factory()->make([
            'id' => 1,
            'role' => 'admin',
        ]);

        $response = $this->actingAs($admin)->get('/admin/pemilih/export?region=regional-istimewa');

        $response->assertOk();
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $content = $response->streamedContent();
        $this->assertStringContainsString('Hana Pertiwi', $content);
        $this->assertStringContainsString('Fikri Ramadhan', $content);
        $this->assertStringNotContainsString('Nadia Kusuma Putri', $content);
    }
}

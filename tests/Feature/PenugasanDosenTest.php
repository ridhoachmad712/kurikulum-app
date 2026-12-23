<?php

namespace Tests\Feature;

use App\Models\MataKuliah;
use App\Models\ProgramStudi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PenugasanDosenTest extends TestCase
{
    use RefreshDatabase;

    private function seedContext(): array
    {
        Role::findOrCreate('admin');
        Role::findOrCreate('dosen');

        $prodi = ProgramStudi::create([
            'kode' => 'MAN-S1',
            'nama' => 'S1 Manajemen',
            'jenjang' => 'S1',
            'aktif' => true,
        ]);

        $admin = User::factory()->create(['program_studi_id' => $prodi->id]);
        $admin->assignRole('admin');

        $dosen = User::factory()->create([
            'program_studi_id' => $prodi->id,
            'name' => 'Dr. Budi',
            'nip' => '198001012005011001',
        ]);
        $dosen->assignRole('dosen');

        $mk = MataKuliah::create([
            'program_studi_id' => $prodi->id,
            'kode_rps' => 'MK101',
            'nama' => 'Manajemen Keuangan',
            'sks' => 3,
            'semester' => 3,
            'aktif' => true,
            'urutan' => 1,
        ]);

        return compact('admin', 'dosen', 'mk');
    }

    public function test_admin_can_view_penugasan_page_with_route_url(): void
    {
        ['admin' => $admin, 'dosen' => $dosen, 'mk' => $mk] = $this->seedContext();

        $this->actingAs($admin)
            ->get(route('admin.penugasan.index'))
            ->assertOk()
            ->assertSee($dosen->name)
            ->assertSee(route('admin.penugasan.toggle', $mk), false);
    }

    public function test_admin_can_attach_dosen_idempotently_and_detach(): void
    {
        ['admin' => $admin, 'dosen' => $dosen, 'mk' => $mk] = $this->seedContext();

        $this->actingAs($admin)
            ->postJson(route('admin.penugasan.toggle', $mk), [
                'user_id' => $dosen->id,
                'action' => 'attach',
            ])
            ->assertOk()
            ->assertJson(['ok' => true, 'attached' => true])
            ->assertJsonCount(1, 'dosens');

        // Re-attaching the same lecturer should keep them assigned (not toggle off).
        $this->actingAs($admin)
            ->postJson(route('admin.penugasan.toggle', $mk), [
                'user_id' => $dosen->id,
                'action' => 'attach',
            ])
            ->assertOk()
            ->assertJson(['ok' => true, 'attached' => true])
            ->assertJsonCount(1, 'dosens');

        // Detaching removes the lecturer.
        $this->actingAs($admin)
            ->postJson(route('admin.penugasan.toggle', $mk), [
                'user_id' => $dosen->id,
                'action' => 'detach',
            ])
            ->assertOk()
            ->assertJson(['ok' => true, 'attached' => false])
            ->assertJsonCount(0, 'dosens');
    }

    public function test_dosen_cannot_assign_lecturers(): void
    {
        ['dosen' => $dosen, 'mk' => $mk] = $this->seedContext();

        $this->actingAs($dosen)
            ->postJson(route('admin.penugasan.toggle', $mk), [
                'user_id' => $dosen->id,
                'action' => 'attach',
            ])
            ->assertForbidden();
    }
}

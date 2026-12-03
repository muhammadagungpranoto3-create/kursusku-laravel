<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Participant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * UAS Project Akhir 15 - Role Admin dan Operator.
 * Mengikuti tabel hak akses di panduan:
 *   Lihat dashboard & data operasional   Admin Ya  | Operator Ya
 *   Tambah / edit Course & Participant   Admin Ya  | Operator Ya
 *   Tambah Enrollment                    Admin Ya  | Operator Ya
 *   Delete Course & Participant          Admin Ya  | Operator TIDAK
 *   Kelola akun Admin / Operator         Admin Ya  | Operator TIDAK
 *   Edit profil & password sendiri       Admin Ya  | Operator Ya
 */
class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    private function course(string $code = 'RBAC-1'): Course
    {
        return Course::create([
            'code' => $code, 'name' => 'Kursus '.$code, 'description' => null,
            'fee' => 100000, 'quota' => 10, 'start_date' => '2026-12-20', 'status' => 'open',
        ]);
    }

    private function participant(string $email = 'rbac@example.test'): Participant
    {
        return Participant::create(['name' => 'Peserta RBAC', 'email' => $email]);
    }

    // ---------- Guest & user biasa ----------

    public function test_guest_diarahkan_ke_login_untuk_area_staff(): void
    {
        foreach (['/courses', '/participants', '/enrollments', '/enrollments/create', '/dashboard'] as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }
    }

    public function test_user_biasa_ditolak_di_area_staff(): void
    {
        $this->actingAsRole('user');

        foreach (['/courses', '/participants', '/enrollments', '/admin', '/admin/users'] as $url) {
            $this->get($url)->assertForbidden();
        }
    }

    // ---------- Operator ----------

    public function test_operator_bisa_membuka_dashboard_dan_data_operasional(): void
    {
        $this->actingAsRole('operator');

        $this->get(route('dashboard'))->assertOk()->assertSee('Total course');
        $this->get(route('courses.index'))->assertOk();
        $this->get(route('participants.index'))->assertOk();
        $this->get(route('enrollments.index'))->assertOk();
    }

    public function test_operator_bisa_tambah_dan_edit_course_serta_participant(): void
    {
        $this->actingAsRole('operator');

        $this->post(route('courses.store'), [
            'code' => 'OP-1', 'name' => 'Kursus Operator', 'fee' => 1000,
            'quota' => 10, 'start_date' => '2026-12-20', 'status' => 'open',
        ])->assertRedirect(route('courses.index'));
        $this->assertDatabaseHas('courses', ['code' => 'OP-1']);

        $course = Course::where('code', 'OP-1')->first();
        $this->put(route('courses.update', $course), [
            'code' => 'OP-1', 'name' => 'Nama Diubah', 'fee' => 1000,
            'quota' => 10, 'start_date' => '2026-12-20', 'status' => 'open',
        ])->assertRedirect(route('courses.show', $course));
        $this->assertDatabaseHas('courses', ['id' => $course->id, 'name' => 'Nama Diubah']);

        $this->post(route('participants.store'), ['name' => 'Peserta Baru', 'email' => 'baru@example.test'])
            ->assertRedirect();
        $participant = Participant::where('email', 'baru@example.test')->first();
        $this->assertNotNull($participant);

        $this->put(route('participants.update', $participant), ['name' => 'Peserta Diubah', 'email' => 'baru@example.test'])
            ->assertRedirect(route('participants.show', $participant));
        $this->assertDatabaseHas('participants', ['id' => $participant->id, 'name' => 'Peserta Diubah']);
    }

    public function test_operator_bisa_tambah_enrollment(): void
    {
        $this->actingAsRole('operator');
        $course = $this->course();
        $participant = $this->participant();

        $this->post(route('enrollments.store'), [
            'participant_id' => $participant->id, 'course_id' => $course->id,
        ])->assertRedirect(route('enrollments.index'));

        $this->assertDatabaseHas('enrollments', ['participant_id' => $participant->id, 'course_id' => $course->id]);
    }

    public function test_operator_tidak_bisa_delete_course_dan_participant(): void
    {
        $this->actingAsRole('operator');
        $course = $this->course();
        $participant = $this->participant();

        $this->delete(route('courses.destroy', $course))->assertForbidden();
        $this->delete(route('participants.destroy', $participant))->assertForbidden();

        $this->assertDatabaseHas('courses', ['id' => $course->id]);
        $this->assertDatabaseHas('participants', ['id' => $participant->id]);
    }

    public function test_operator_tidak_bisa_kelola_akun_staff(): void
    {
        $operator = $this->actingAsRole('operator');

        $this->get(route('admin.dashboard'))->assertForbidden();
        $this->get(route('admin.users.index'))->assertForbidden();
        $this->post(route('admin.users.store'), [
            'name' => 'X', 'username' => 'xxx', 'email' => 'x@example.test',
            'password' => 'password123', 'password_confirmation' => 'password123', 'role' => 'admin',
        ])->assertForbidden();
        $this->delete(route('admin.users.destroy', $operator))->assertForbidden();
    }

    public function test_tombol_hapus_dan_menu_akun_staff_tersembunyi_untuk_operator(): void
    {
        $this->course();
        $this->participant();
        $this->actingAsRole('operator');

        $this->get(route('courses.index'))->assertOk()->assertDontSee('Hapus')->assertDontSee('Akun Staff');
        $this->get(route('participants.index'))->assertOk()->assertDontSee('Hapus');
    }

    public function test_operator_bisa_edit_profil_dan_password_sendiri(): void
    {
        $operator = $this->actingAsRole('operator');

        $this->put(route('profile.update'), [
            'name' => 'Operator Baru', 'username' => 'operatorbaru', 'email' => 'opbaru@example.test',
        ])->assertRedirect(route('profile'));
        $this->assertDatabaseHas('users', ['id' => $operator->id, 'name' => 'Operator Baru']);

        $this->put(route('profile.password'), [
            'current_password' => 'password', 'password' => 'passwordbaru1', 'password_confirmation' => 'passwordbaru1',
        ])->assertSessionHasNoErrors();
    }

    public function test_operator_nonaktif_dikeluarkan_dari_area_staff(): void
    {
        $this->actingAsRole('operator', ['is_active' => false]);

        $this->get(route('courses.index'))->assertRedirect(route('login'));
    }

    // ---------- Admin ----------

    public function test_admin_bisa_delete_course_dan_participant(): void
    {
        $this->actingAsRole('admin');
        $course = $this->course();
        $participant = $this->participant();

        $this->get(route('courses.index'))->assertOk()->assertSee('Hapus')->assertSee('Akun Staff');

        $this->delete(route('courses.destroy', $course))->assertRedirect(route('courses.index'));
        $this->delete(route('participants.destroy', $participant))->assertRedirect(route('participants.index'));

        $this->assertDatabaseMissing('courses', ['id' => $course->id]);
        $this->assertDatabaseMissing('participants', ['id' => $participant->id]);
    }

    public function test_admin_bisa_membuat_akun_operator_dan_role_tidak_valid_ditolak(): void
    {
        $this->actingAsRole('admin');

        $this->get(route('admin.users.index'))->assertOk();

        $payload = [
            'name' => 'Operator Baru', 'username' => 'opbaru', 'email' => 'opbaru@kursusku.test',
            'password' => 'password123', 'password_confirmation' => 'password123', 'role' => 'operator',
        ];

        $this->post(route('admin.users.store'), $payload)->assertRedirect(route('admin.users.index'));
        $this->assertDatabaseHas('users', ['username' => 'opbaru', 'role' => 'operator']);

        $this->post(route('admin.users.store'), array_merge($payload, [
            'username' => 'hacker', 'email' => 'hacker@kursusku.test', 'role' => 'superadmin',
        ]))->assertSessionHasErrors('role');
        $this->assertDatabaseMissing('users', ['username' => 'hacker']);
    }

    public function test_admin_tidak_bisa_menurunkan_role_sendiri(): void
    {
        $admin = $this->actingAsRole('admin');

        $this->put(route('admin.users.update', $admin), [
            'name' => $admin->name, 'username' => $admin->username, 'email' => $admin->email, 'role' => 'operator',
        ]);

        $this->assertSame('admin', $admin->fresh()->role);
    }

    public function test_login_operator_diarahkan_ke_dashboard_dan_admin_ke_admin_panel(): void
    {
        User::factory()->create(['username' => 'opx', 'email' => 'opx@kursusku.test', 'role' => 'operator']);
        User::factory()->create(['username' => 'admx', 'email' => 'admx@kursusku.test', 'role' => 'admin']);

        $this->post(route('login.store'), ['login' => 'opx', 'password' => 'password'])
            ->assertRedirect(route('dashboard'));
        $this->post(route('logout'));

        $this->post(route('login.store'), ['login' => 'admx', 'password' => 'password'])
            ->assertRedirect(route('admin.dashboard'));
    }
}

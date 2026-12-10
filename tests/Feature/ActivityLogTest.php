<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Course;
use App\Models\Participant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** UAS Project Akhir 16 - Audit Log aktivitas Admin/Staff. */
class ActivityLogTest extends TestCase
{
    use RefreshDatabase;

    private function courseData(array $o = []): array
    {
        return array_merge([
            'code' => 'LOG-01', 'name' => 'Kursus Log', 'description' => 'uji',
            'fee' => 100000, 'quota' => 20, 'start_date' => '2026-12-20', 'status' => 'open',
        ], $o);
    }

    public function test_admin_membuat_course_log_create_tercatat(): void
    {
        $admin = $this->actingAsRole('admin');

        $this->post(route('courses.store'), $this->courseData())->assertRedirect();

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id, 'action' => 'CREATE', 'module' => 'Course',
        ]);
        $this->assertNotNull(ActivityLog::first()->ip_address);
    }

    public function test_admin_mengubah_course_log_update_tercatat(): void
    {
        $this->actingAsRole('admin');
        $course = Course::create($this->courseData());

        $this->put(route('courses.update', $course), $this->courseData(['name' => 'Nama Baru']))->assertRedirect();

        $this->assertDatabaseHas('activity_logs', ['action' => 'UPDATE', 'module' => 'Course', 'record_id' => $course->id]);
    }

    public function test_admin_menghapus_data_log_delete_tercatat(): void
    {
        $this->actingAsRole('admin');
        $course = Course::create($this->courseData());
        $participant = Participant::create(['name' => 'Citra Nabila', 'email' => 'citra@example.test']);

        $this->delete(route('courses.destroy', $course))->assertRedirect();
        $this->delete(route('participants.destroy', $participant))->assertRedirect();

        $this->assertDatabaseHas('activity_logs', ['action' => 'DELETE', 'module' => 'Course', 'record_id' => $course->id]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'DELETE', 'module' => 'Participant', 'description' => 'Menghapus participant Citra Nabila.']);
    }

    public function test_participant_dan_enrollment_dicatat_dan_operator_tercatat_namanya(): void
    {
        $operator = $this->actingAsRole('operator', ['name' => 'Operator Satu']);
        $course = Course::create($this->courseData());

        $this->post(route('participants.store'), ['name' => 'Budi', 'email' => 'budi@example.test'])->assertRedirect();
        $participant = Participant::first();
        $this->post(route('enrollments.store'), ['participant_id' => $participant->id, 'course_id' => $course->id])->assertRedirect();

        $this->assertDatabaseHas('activity_logs', ['user_id' => $operator->id, 'action' => 'CREATE', 'module' => 'Participant']);
        $this->assertDatabaseHas('activity_logs', ['user_id' => $operator->id, 'action' => 'CREATE', 'module' => 'Enrollment']);
    }

    public function test_aksi_gagal_validasi_tidak_dicatat(): void
    {
        $this->actingAsRole('admin');

        $this->post(route('courses.store'), $this->courseData(['name' => '']))->assertSessionHasErrors('name');

        $this->assertDatabaseCount('activity_logs', 0);
    }

    public function test_filter_action_module_user_dan_tanggal(): void
    {
        $admin = $this->actingAsRole('admin');
        $operator = \App\Models\User::factory()->create(['role' => 'operator', 'name' => 'Operator Dua']);

        ActivityLog::create(['user_id' => $admin->id, 'action' => 'CREATE', 'module' => 'Course', 'record_id' => 1, 'description' => 'Log-A-create']);
        ActivityLog::create(['user_id' => $admin->id, 'action' => 'DELETE', 'module' => 'Participant', 'record_id' => 2, 'description' => 'Log-B-delete']);
        $old = ActivityLog::create(['user_id' => $operator->id, 'action' => 'UPDATE', 'module' => 'Course', 'record_id' => 3, 'description' => 'Log-C-update']);
        $old->forceFill(['created_at' => '2026-01-05 10:00:00'])->save();

        $this->get(route('admin.activity-logs.index', ['action' => 'DELETE']))
            ->assertSee('Log-B-delete')->assertDontSee('Log-A-create')->assertDontSee('Log-C-update');

        $this->get(route('admin.activity-logs.index', ['module' => 'Course']))
            ->assertSee('Log-A-create')->assertSee('Log-C-update')->assertDontSee('Log-B-delete');

        $this->get(route('admin.activity-logs.index', ['user' => $operator->id]))
            ->assertSee('Log-C-update')->assertDontSee('Log-A-create');

        $this->get(route('admin.activity-logs.index', ['date' => '2026-01-05']))
            ->assertSee('Log-C-update')->assertDontSee('Log-A-create')->assertDontSee('Log-B-delete');
    }

    public function test_pagination_15_log_per_halaman(): void
    {
        $this->actingAsRole('admin');
        for ($i = 1; $i <= 20; $i++) {
            ActivityLog::create(['action' => 'CREATE', 'module' => 'Course', 'record_id' => $i, 'description' => "Log nomor {$i}"]);
        }

        $this->get(route('admin.activity-logs.index'))->assertOk()->assertSee('dari <strong>20</strong> log', false);
        $this->get(route('admin.activity-logs.index', ['page' => 2]))->assertOk()->assertSee('Log nomor 1');
    }

    public function test_hanya_admin_boleh_membuka_audit_log(): void
    {
        $this->actingAsRole('operator');
        $this->get(route('admin.activity-logs.index'))->assertForbidden();

        auth()->logout();
        $this->actingAsRole('user');
        $this->get(route('admin.activity-logs.index'))->assertForbidden();
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get(route('admin.activity-logs.index'))->assertRedirect(route('login'));
    }
}

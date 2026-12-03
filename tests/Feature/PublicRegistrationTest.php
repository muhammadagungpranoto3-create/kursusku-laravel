<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Participant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * UAS Project Akhir 15 - Registrasi Visitor ke Course (tabel pengujian di panduan).
 * Semua tes berjalan sebagai Visitor (tidak login).
 */
class PublicRegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    private function course(string $code = 'PUB-1', array $override = []): Course
    {
        return Course::create(array_merge([
            'code' => $code, 'name' => 'Kursus '.$code, 'description' => 'Uji pendaftaran.',
            'fee' => 100000, 'quota' => 5, 'start_date' => '2026-12-20', 'status' => 'open',
        ], $override));
    }

    private function register(Course $course, array $override = [])
    {
        return $this->post(route('registration.store'), array_merge([
            'course_id' => $course->id,
            'name' => 'Visitor Uji',
            'email' => 'visitor@example.test',
            'phone' => '081234567890',
        ], $override));
    }

    public function test_visitor_membuka_form_pendaftaran_tanpa_login(): void
    {
        $this->course('OPEN-1');
        $this->course('DRAFT-1', ['status' => 'draft']);
        $this->course('CLOSED-1', ['status' => 'closed']);

        $this->get(route('registration.create'))
            ->assertOk()
            ->assertSee('OPEN-1')
            ->assertDontSee('DRAFT-1')
            ->assertDontSee('CLOSED-1')
            ->assertSee('enctype="multipart/form-data"', false);

        $this->assertGuest();
    }

    public function test_alamat_lama_pendaftaran_diarahkan_ke_form_publik(): void
    {
        $this->get('/pendaftaran')->assertRedirect('/daftar');
    }

    public function test_visitor_mendaftar_course_open_berhasil(): void
    {
        $course = $this->course();

        $this->register($course)
            ->assertRedirect(route('registration.create'))
            ->assertSessionHas('success');

        $participant = Participant::where('email', 'visitor@example.test')->first();
        $this->assertNotNull($participant);
        $this->assertDatabaseHas('enrollments', [
            'participant_id' => $participant->id, 'course_id' => $course->id, 'status' => 'registered',
        ]);
    }

    public function test_visitor_mencoba_course_closed_atau_draft_ditolak(): void
    {
        foreach (['closed', 'draft'] as $status) {
            $course = $this->course('X-'.$status, ['status' => $status]);

            $this->register($course)->assertSessionHasErrors('course_id');
        }

        $this->assertSame(0, Participant::count());
        $this->assertSame(0, Enrollment::count());
    }

    public function test_course_tidak_ada_ditolak(): void
    {
        $this->post(route('registration.store'), [
            'course_id' => 99999, 'name' => 'Visitor Uji', 'email' => 'visitor@example.test',
        ])->assertSessionHasErrors('course_id');
    }

    public function test_email_baru_membuat_participant_baru(): void
    {
        $course = $this->course();

        $this->register($course, ['email' => 'satu@example.test']);
        $this->register($course, ['email' => 'dua@example.test', 'name' => 'Peserta Dua']);

        $this->assertSame(2, Participant::count());
        $this->assertSame(2, Enrollment::count());
    }

    public function test_email_lama_memakai_participant_lama(): void
    {
        $a = $this->course('A-1');
        $b = $this->course('B-1');

        $this->register($a, ['name' => 'Nama Asli']);
        $this->register($b, ['name' => 'Nama Lain']); // email sama, course berbeda

        $this->assertSame(1, Participant::count());
        $this->assertSame(2, Enrollment::count());
        $this->assertSame('Nama Asli', Participant::first()->name); // data lama tidak ditimpa
    }

    public function test_email_huruf_besar_dianggap_email_yang_sama(): void
    {
        $a = $this->course('A-1');
        $b = $this->course('B-1');

        $this->register($a, ['email' => 'visitor@example.test']);
        $this->register($b, ['email' => '  VISITOR@Example.Test ']);

        $this->assertSame(1, Participant::count());
    }

    public function test_participant_mendaftar_course_yang_sama_dua_kali_ditolak(): void
    {
        $course = $this->course();

        $this->register($course)->assertSessionHasNoErrors();
        $this->register($course)->assertSessionHasErrors('email');

        $this->assertSame(1, Participant::count());
        $this->assertSame(1, Enrollment::count());
    }

    public function test_kuota_penuh_ditolak(): void
    {
        $course = $this->course('FULL-1', ['quota' => 1]);

        $this->register($course, ['email' => 'pertama@example.test'])->assertSessionHasNoErrors();
        $this->register($course, ['email' => 'kedua@example.test'])->assertSessionHasErrors('course_id');

        $this->assertSame(1, Enrollment::count());
        $this->assertSame(1, Participant::count());
    }

    public function test_validasi_dijalankan_di_server(): void
    {
        $this->post(route('registration.store'), [])
            ->assertSessionHasErrors(['course_id', 'name', 'email']);

        $this->register($this->course(), ['email' => 'bukan-email'])->assertSessionHasErrors('email');
        $this->register($this->course('P-2'), ['phone' => 'abc'])->assertSessionHasErrors('phone');

        $this->assertSame(0, Participant::count());
    }

    public function test_upload_jpg_dan_png_berhasil(): void
    {
        $course = $this->course();

        $this->register($course, ['email' => 'jpg@example.test', 'photo' => UploadedFile::fake()->image('foto.jpg', 200, 200)])
            ->assertSessionHasNoErrors();
        $this->register($course, ['email' => 'png@example.test', 'photo' => UploadedFile::fake()->image('foto.png', 200, 200)])
            ->assertSessionHasNoErrors();

        foreach (['jpg@example.test', 'png@example.test'] as $email) {
            $participant = Participant::where('email', $email)->first();
            $this->assertNotNull($participant->photo);
            Storage::disk('public')->assertExists($participant->photo);
        }
    }

    public function test_upload_file_bukan_gambar_ditolak(): void
    {
        $course = $this->course();

        $this->register($course, ['photo' => UploadedFile::fake()->create('dokumen.pdf', 50, 'application/pdf')])
            ->assertSessionHasErrors('photo');
        $this->register($course, ['photo' => UploadedFile::fake()->create('skrip.php', 5, 'text/x-php')])
            ->assertSessionHasErrors('photo');
        $this->register($course, ['photo' => UploadedFile::fake()->image('besar.jpg')->size(3000)])
            ->assertSessionHasErrors('photo');

        $this->assertSame(0, Participant::count());
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_pendaftaran_ditolak_tidak_meninggalkan_file_foto(): void
    {
        $course = $this->course();
        $this->register($course); // pendaftaran pertama (tanpa foto)

        $this->register($course, ['photo' => UploadedFile::fake()->image('foto.jpg')])
            ->assertSessionHasErrors('email');

        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_foto_participant_lama_tidak_ditimpa_oleh_visitor(): void
    {
        $a = $this->course('A-1');
        $b = $this->course('B-1');

        $this->register($a, ['photo' => UploadedFile::fake()->image('asli.jpg')]);
        $asli = Participant::first()->photo;

        $this->register($b, ['photo' => UploadedFile::fake()->image('timpa.jpg')]);

        $this->assertSame($asli, Participant::first()->fresh()->photo);
        $this->assertCount(1, Storage::disk('public')->allFiles());
    }

    public function test_participant_lama_tanpa_foto_dilengkapi_fotonya(): void
    {
        $a = $this->course('A-1');
        $b = $this->course('B-1');

        $this->register($a); // tanpa foto
        $this->register($b, ['photo' => UploadedFile::fake()->image('baru.jpg')]);

        $participant = Participant::first();
        $this->assertNotNull($participant->photo);
        Storage::disk('public')->assertExists($participant->photo);
    }
}

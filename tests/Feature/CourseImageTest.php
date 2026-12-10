<?php

namespace Tests\Feature;

use App\Models\Course;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\MakesFakeUploads;
use Tests\TestCase;

/** UAS Project Akhir 16 - upload foto dan detail pada setiap Course. */
class CourseImageTest extends TestCase
{
    use MakesFakeUploads;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->actingAsRole('admin');
    }

    private function data(array $o = []): array
    {
        return array_merge([
            'code' => 'IMG-01', 'name' => 'Kursus Foto', 'description' => 'uji foto',
            'fee' => 150000, 'quota' => 15, 'start_date' => '2026-12-25', 'status' => 'open',
        ], $o);
    }

    public function test_tambah_course_dengan_foto_jpg_dan_png(): void
    {
        $this->post(route('courses.store'), $this->data(['image' => $this->fakeJpeg()]))->assertRedirect(route('courses.index'));
        $this->post(route('courses.store'), $this->data(['code' => 'IMG-02', 'image' => $this->fakePng()]))->assertRedirect(route('courses.index'));

        foreach (Course::all() as $course) {
            $this->assertNotNull($course->image);
            Storage::disk('public')->assertExists($course->image);
            $this->assertStringStartsWith('courses/', $course->image);
        }
    }

    public function test_tambah_course_tanpa_foto_tetap_berhasil_dan_memakai_gambar_pengganti(): void
    {
        $this->post(route('courses.store'), $this->data())->assertRedirect();

        $course = Course::first();
        $this->assertNull($course->image);
        $this->assertStringContainsString('images/default-course.svg', $course->image_url);
    }

    public function test_edit_dengan_foto_baru_mengganti_foto_dan_menghapus_file_lama(): void
    {
        $this->post(route('courses.store'), $this->data(['image' => $this->fakePng()]));
        $course = Course::first();
        $old = $course->image;

        $this->put(route('courses.update', $course), $this->data(['image' => $this->fakeJpeg()]))->assertRedirect();

        $course->refresh();
        $this->assertNotSame($old, $course->image);
        Storage::disk('public')->assertExists($course->image);
        Storage::disk('public')->assertMissing($old);
    }

    public function test_edit_tanpa_memilih_foto_mempertahankan_foto_lama(): void
    {
        $this->post(route('courses.store'), $this->data(['image' => $this->fakePng()]));
        $course = Course::first();
        $old = $course->image;

        $this->put(route('courses.update', $course), $this->data(['name' => 'Nama Diubah']))->assertRedirect();

        $this->assertSame($old, $course->fresh()->image);
        Storage::disk('public')->assertExists($old);
    }

    public function test_hapus_foto_lewat_checkbox_kembali_ke_gambar_pengganti(): void
    {
        $this->post(route('courses.store'), $this->data(['image' => $this->fakePng()]));
        $course = Course::first();
        $old = $course->image;

        $this->put(route('courses.update', $course), $this->data(['remove_image' => '1']))->assertRedirect();

        $this->assertNull($course->fresh()->image);
        Storage::disk('public')->assertMissing($old);
    }

    public function test_file_bukan_gambar_dan_terlalu_besar_ditolak(): void
    {
        $this->post(route('courses.store'), $this->data(['image' => $this->fakePdf()]))->assertSessionHasErrors('image');
        $this->post(route('courses.store'), $this->data(['image' => $this->fakeLargePng(3000)]))->assertSessionHasErrors('image');

        $this->assertDatabaseCount('courses', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_file_gagal_validasi_saat_edit_tidak_mengubah_foto_lama(): void
    {
        $this->post(route('courses.store'), $this->data(['image' => $this->fakePng()]));
        $course = Course::first();
        $old = $course->image;

        $this->put(route('courses.update', $course), $this->data(['image' => $this->fakePdf()]))->assertSessionHasErrors('image');

        $this->assertSame($old, $course->fresh()->image);
        Storage::disk('public')->assertExists($old);
    }

    public function test_hapus_course_menghapus_file_fotonya(): void
    {
        $this->post(route('courses.store'), $this->data(['image' => $this->fakePng()]));
        $course = Course::first();
        $path = $course->image;

        $this->delete(route('courses.destroy', $course))->assertRedirect();

        Storage::disk('public')->assertMissing($path);
    }

    public function test_foto_tampil_di_katalog_beranda_dan_detail(): void
    {
        $this->post(route('courses.store'), $this->data(['image' => $this->fakePng()]));
        $course = Course::first();
        $url = asset('storage/'.$course->image);

        $this->get(route('courses.index'))->assertOk()->assertSee($url, false);
        $this->get(route('courses.show', $course))->assertOk()->assertSee($url, false)
            ->assertSee('IMG-01')->assertSee('Kursus Foto')->assertSee('uji foto')->assertSee('15 peserta');
        auth()->logout();
        $this->get(route('home'))->assertOk()->assertSee($url, false);
    }

    public function test_form_tambah_dan_edit_memakai_multipart(): void
    {
        $course = Course::create($this->data());

        $this->get(route('courses.create'))->assertSee('enctype="multipart/form-data"', false)->assertSee('Foto Course');
        $this->get(route('courses.edit', $course))->assertSee('enctype="multipart/form-data"', false)->assertSee('Foto Course');
    }

    public function test_operator_boleh_upload_foto_tetapi_tidak_boleh_hapus_course(): void
    {
        auth()->logout();
        $this->actingAsRole('operator');

        $this->post(route('courses.store'), $this->data(['image' => $this->fakePng()]))->assertRedirect();
        $course = Course::first();
        Storage::disk('public')->assertExists($course->image);

        $this->delete(route('courses.destroy', $course))->assertForbidden();
        Storage::disk('public')->assertExists($course->image);
    }
}

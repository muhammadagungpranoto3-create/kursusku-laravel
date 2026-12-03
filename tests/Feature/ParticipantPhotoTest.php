<?php

namespace Tests\Feature;

use App\Models\Participant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * UAS Project Akhir 15 - foto Participant: upload, ganti, default avatar, tampil untuk Admin.
 */
class ParticipantPhotoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    private function payload(array $override = []): array
    {
        return array_merge(['name' => 'Peserta Foto', 'email' => 'foto@example.test', 'phone' => '081234567890'], $override);
    }

    public function test_staff_upload_jpg_dan_png_berhasil(): void
    {
        $this->actingAsRole('operator');

        $this->post(route('participants.store'), $this->payload(['email' => 'a@example.test', 'photo' => UploadedFile::fake()->image('a.jpg')]))
            ->assertSessionHasNoErrors();
        $this->post(route('participants.store'), $this->payload(['email' => 'b@example.test', 'photo' => UploadedFile::fake()->image('b.png')]))
            ->assertSessionHasNoErrors();

        foreach (['a@example.test', 'b@example.test'] as $email) {
            Storage::disk('public')->assertExists(Participant::where('email', $email)->first()->photo);
        }
    }

    public function test_upload_file_bukan_gambar_ditolak(): void
    {
        $this->actingAsRole('admin');

        $this->post(route('participants.store'), $this->payload(['photo' => UploadedFile::fake()->create('cv.pdf', 20, 'application/pdf')]))
            ->assertSessionHasErrors('photo');
        $this->post(route('participants.store'), $this->payload(['photo' => UploadedFile::fake()->create('gambar.svg', 2, 'image/svg+xml')]))
            ->assertSessionHasErrors('photo');

        $this->assertSame(0, Participant::count());
    }

    public function test_foto_diganti_foto_baru_tampil_dan_file_lama_dihapus(): void
    {
        $this->actingAsRole('operator');

        $this->post(route('participants.store'), $this->payload(['photo' => UploadedFile::fake()->image('lama.jpg')]));
        $participant = Participant::first();
        $lama = $participant->photo;

        $this->put(route('participants.update', $participant), $this->payload(['photo' => UploadedFile::fake()->image('baru.png')]))
            ->assertSessionHasNoErrors();

        $participant->refresh();
        $this->assertNotSame($lama, $participant->photo);
        Storage::disk('public')->assertMissing($lama);
        Storage::disk('public')->assertExists($participant->photo);

        $this->get(route('participants.show', $participant))
            ->assertOk()
            ->assertSee($participant->photo_url, false)
            ->assertDontSee(basename($lama), false);
    }

    public function test_update_tanpa_foto_baru_mempertahankan_foto_lama(): void
    {
        $this->actingAsRole('operator');

        $this->post(route('participants.store'), $this->payload(['photo' => UploadedFile::fake()->image('lama.jpg')]));
        $participant = Participant::first();
        $lama = $participant->photo;

        $this->put(route('participants.update', $participant), $this->payload(['name' => 'Nama Baru']));

        $this->assertSame($lama, $participant->fresh()->photo);
        Storage::disk('public')->assertExists($lama);
    }

    public function test_hapus_foto_kembali_ke_default_avatar(): void
    {
        $this->actingAsRole('operator');

        $this->post(route('participants.store'), $this->payload(['photo' => UploadedFile::fake()->image('lama.jpg')]));
        $participant = Participant::first();
        $lama = $participant->photo;

        $this->put(route('participants.update', $participant), $this->payload(['remove_photo' => '1']));

        $this->assertNull($participant->fresh()->photo);
        Storage::disk('public')->assertMissing($lama);
    }

    public function test_participant_tanpa_foto_menampilkan_default_avatar(): void
    {
        $this->actingAsRole('admin');
        $participant = Participant::create(['name' => 'Tanpa Foto', 'email' => 'nofoto@example.test']);

        $this->assertStringContainsString('images/default-avatar.svg', $participant->photo_url);

        $this->get(route('participants.index'))->assertOk()->assertSee('images/default-avatar.svg', false);
        $this->get(route('participants.show', $participant))->assertOk()->assertSee('images/default-avatar.svg', false);
    }

    public function test_file_foto_hilang_tetap_menampilkan_default_avatar(): void
    {
        $participant = Participant::create(['name' => 'Hilang', 'email' => 'hilang@example.test', 'photo' => 'participants/tidak-ada.jpg']);

        $this->assertStringContainsString('images/default-avatar.svg', $participant->photo_url);
    }

    public function test_admin_membuka_data_participant_foto_tampil(): void
    {
        $this->actingAsRole('admin');

        $this->post(route('participants.store'), $this->payload(['photo' => UploadedFile::fake()->image('ada.jpg')]));
        $participant = Participant::first();

        $this->get(route('participants.index'))->assertOk()->assertSee($participant->photo_url, false);
        $this->get(route('participants.show', $participant))->assertOk()->assertSee($participant->photo_url, false);
    }

    public function test_hapus_participant_menghapus_file_foto(): void
    {
        $this->actingAsRole('admin');

        $this->post(route('participants.store'), $this->payload(['photo' => UploadedFile::fake()->image('ada.jpg')]));
        $participant = Participant::first();
        $foto = $participant->photo;

        $this->delete(route('participants.destroy', $participant))->assertRedirect(route('participants.index'));

        $this->assertDatabaseMissing('participants', ['id' => $participant->id]);
        Storage::disk('public')->assertMissing($foto);
    }

    public function test_email_participant_harus_unik_dan_valid(): void
    {
        $this->actingAsRole('operator');
        Participant::create(['name' => 'Sudah Ada', 'email' => 'ada@example.test']);

        $this->post(route('participants.store'), $this->payload(['email' => 'ada@example.test']))->assertSessionHasErrors('email');
        $this->post(route('participants.store'), $this->payload(['email' => 'salah']))->assertSessionHasErrors('email');
        $this->post(route('participants.store'), [])->assertSessionHasErrors(['name', 'email']);
    }
}

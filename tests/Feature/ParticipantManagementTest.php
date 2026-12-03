<?php

namespace Tests\Feature;

use App\Models\Participant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\MakesFakeUploads;
use Tests\TestCase;

/**
 * UAS 15 - foto Participant pada sisi staff.
 */
class ParticipantManagementTest extends TestCase
{
    use MakesFakeUploads;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->actingAs(User::factory()->operator()->create());
    }

    private function makeParticipant(array $override = []): Participant
    {
        return Participant::create(array_merge([
            'name' => 'Rani Putri',
            'email' => 'rani@example.test',
        ], $override));
    }

    private function storeWithPhoto(string $email = 'rani@example.test'): Participant
    {
        $this->post(route('participants.store'), [
            'name' => 'Rani Putri',
            'email' => $email,
            'photo' => $this->fakePng(),
        ])->assertSessionHasNoErrors();

        return Participant::where('email', $email)->firstOrFail();
    }

    public function test_staff_menambah_participant_dengan_foto(): void
    {
        $participant = $this->storeWithPhoto();

        $this->assertNotNull($participant->photo);
        Storage::disk('public')->assertExists($participant->photo);
    }

    // 11. Admin membuka data Participant -> foto tampil
    public function test_admin_membuka_data_participant_foto_tampil(): void
    {
        $participant = $this->storeWithPhoto();

        $this->actingAs(User::factory()->admin()->create());

        $this->get(route('participants.index'))
            ->assertOk()
            ->assertSee('/storage/'.$participant->photo, false);
        $this->get(route('participants.show', $participant))
            ->assertOk()
            ->assertSee('/storage/'.$participant->photo, false);
    }

    // 10. Participant tidak mempunyai foto -> default avatar tampil
    public function test_participant_tanpa_foto_menampilkan_default_avatar(): void
    {
        $participant = $this->makeParticipant();

        // Pola `.svg"` hanya cocok dengan atribut src (atribut onerror berakhir dengan `.svg'`).
        $this->get(route('participants.index'))
            ->assertOk()
            ->assertSee('/images/default-avatar.svg"', false);
        $this->get(route('participants.show', $participant))
            ->assertOk()
            ->assertSee('/images/default-avatar.svg"', false);
    }

    public function test_participant_dengan_foto_tidak_menampilkan_default_avatar(): void
    {
        $participant = $this->storeWithPhoto();

        $this->get(route('participants.show', $participant))
            ->assertDontSee('/images/default-avatar.svg"', false);
    }

    // 9. Foto Participant diganti -> foto baru tampil
    public function test_foto_diganti_foto_baru_tampil_dan_file_lama_dihapus(): void
    {
        $participant = $this->storeWithPhoto();
        $lama = $participant->photo;

        $this->put(route('participants.update', $participant), [
            'name' => $participant->name,
            'email' => $participant->email,
            'photo' => $this->fakeJpeg(),
        ])->assertSessionHasNoErrors();

        $baru = $participant->fresh()->photo;
        $this->assertNotSame($lama, $baru);
        Storage::disk('public')->assertExists($baru);
        Storage::disk('public')->assertMissing($lama);

        $this->get(route('participants.show', $participant))->assertSee('/storage/'.$baru, false);
    }

    public function test_foto_dapat_dihapus_kembali_ke_default_avatar(): void
    {
        $participant = $this->storeWithPhoto();
        $lama = $participant->photo;

        $this->put(route('participants.update', $participant), [
            'name' => $participant->name,
            'email' => $participant->email,
            'remove_photo' => '1',
        ])->assertSessionHasNoErrors();

        $this->assertNull($participant->fresh()->photo);
        Storage::disk('public')->assertMissing($lama);
    }

    public function test_update_tanpa_file_baru_mempertahankan_foto(): void
    {
        $participant = $this->storeWithPhoto();
        $lama = $participant->photo;

        $this->put(route('participants.update', $participant), [
            'name' => 'Nama Baru',
            'email' => $participant->email,
        ])->assertSessionHasNoErrors();

        $this->assertSame($lama, $participant->fresh()->photo);
        $this->assertSame('Nama Baru', $participant->fresh()->name);
    }

    public function test_file_bukan_gambar_ditolak_dan_foto_lama_aman(): void
    {
        $participant = $this->storeWithPhoto();
        $lama = $participant->photo;

        $this->put(route('participants.update', $participant), [
            'name' => $participant->name,
            'email' => $participant->email,
            'photo' => $this->fakePdf(),
        ])->assertSessionHasErrors('photo');

        $this->post(route('participants.store'), [
            'name' => 'Lain', 'email' => 'lain@example.test', 'photo' => $this->fakeTextAsJpg(),
        ])->assertSessionHasErrors('photo');

        $this->assertSame($lama, $participant->fresh()->photo);
        Storage::disk('public')->assertExists($lama);
        $this->assertDatabaseMissing('participants', ['email' => 'lain@example.test']);
    }

    public function test_email_participant_harus_unik_tetapi_boleh_email_sendiri(): void
    {
        $a = $this->makeParticipant(['email' => 'a@example.test']);
        $this->makeParticipant(['name' => 'B', 'email' => 'b@example.test']);

        $this->post(route('participants.store'), ['name' => 'Baru', 'email' => 'A@example.test'])
            ->assertSessionHasErrors('email');
        $this->put(route('participants.update', $a), ['name' => 'A', 'email' => 'b@example.test'])
            ->assertSessionHasErrors('email');
        $this->put(route('participants.update', $a), ['name' => 'A Baru', 'email' => 'a@example.test'])
            ->assertSessionHasNoErrors();
    }

    public function test_admin_menghapus_participant_beserta_fotonya(): void
    {
        $participant = $this->storeWithPhoto();
        $foto = $participant->photo;

        $this->actingAs(User::factory()->admin()->create());

        $this->delete(route('participants.destroy', $participant))
            ->assertRedirect(route('participants.index'));

        $this->assertDatabaseMissing('participants', ['id' => $participant->id]);
        Storage::disk('public')->assertMissing($foto);
    }

    public function test_pencarian_participant(): void
    {
        $this->makeParticipant(['name' => 'Rani Putri', 'email' => 'rani@example.test']);
        $this->makeParticipant(['name' => 'Budi Santoso', 'email' => 'budi@example.test']);

        $this->get(route('participants.index', ['q' => 'budi']))
            ->assertOk()
            ->assertSee('Budi Santoso')
            ->assertDontSee('Rani Putri');
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Requests\ParticipantRequest;
use App\Models\Participant;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Kelola Participant (menu "Participant").
 * Admin & Operator: index, create, store, show, edit, update.
 * Admin saja: destroy (dibatasi di routes/web.php lewat middleware "admin").
 */
class ParticipantController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));

        $participants = Participant::query()
            ->withCount('enrollments')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('participants.index', compact('participants', 'search'));
    }

    public function create(): View
    {
        return view('participants.create');
    }

    public function store(ParticipantRequest $request): RedirectResponse
    {
        $data = $request->safe()->only(['name', 'email', 'phone']);

        if ($request->hasFile('photo')) {
            $data['photo'] = Participant::storePhoto($request->file('photo'));
        }

        $participant = Participant::create($data);

        ActivityLogger::created('Participant', $participant->id, "Menambahkan participant {$participant->name}.");

        return to_route('participants.show', $participant)
            ->with('success', 'Participant berhasil ditambahkan.');
    }

    public function show(Participant $participant): View
    {
        $participant->load(['enrollments' => fn ($query) => $query->latest()->latest('id')->with('course')]);

        return view('participants.show', compact('participant'));
    }

    public function edit(Participant $participant): View
    {
        return view('participants.edit', compact('participant'));
    }

    public function update(ParticipantRequest $request, Participant $participant): RedirectResponse
    {
        $data = $request->safe()->only(['name', 'email', 'phone']);
        $oldPhoto = $participant->photo;

        if ($request->hasFile('photo')) {
            // Foto baru menggantikan yang lama (nama file baru, jadi langsung tampil).
            $data['photo'] = Participant::storePhoto($request->file('photo'));
        } elseif ($request->boolean('remove_photo')) {
            // Hapus foto -> kembali ke default avatar.
            $data['photo'] = null;
        }

        $participant->update($data);

        if (array_key_exists('photo', $data) && $oldPhoto !== $participant->photo) {
            Participant::deletePhotoFile($oldPhoto);
        }

        ActivityLogger::updated('Participant', $participant->id, "Memperbarui participant {$participant->name}.");

        return to_route('participants.show', $participant)
            ->with('success', 'Participant berhasil diperbarui.');
    }

    public function destroy(Participant $participant): RedirectResponse
    {
        $photo = $participant->photo;
        $id = $participant->id;
        $name = $participant->name;

        // Enrollment milik participant ikut terhapus (cascadeOnDelete di migration).
        $participant->delete();
        Participant::deletePhotoFile($photo);

        ActivityLogger::deleted('Participant', $id, "Menghapus participant {$name}.");

        return to_route('participants.index')
            ->with('success', 'Participant berhasil dihapus.');
    }
}

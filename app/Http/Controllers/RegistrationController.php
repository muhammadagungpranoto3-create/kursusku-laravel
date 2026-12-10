<?php

namespace App\Http\Controllers;

use App\Http\Requests\PublicRegistrationRequest;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Participant;
use App\Services\ActivityLogger;
use App\Services\ParticipantPhoto;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Throwable;

/**
 * UAS 15 - Registrasi Visitor ke Course (halaman publik, tanpa login).
 */
class RegistrationController extends Controller
{
    public function __construct(private ParticipantPhoto $photos)
    {
    }

    public function create(Request $request): View
    {
        // Course open ditampilkan normal; closed ikut tampil (bertanda "ditutup") agar jelas
        // bagi Visitor mengapa tidak bisa mendaftar. Course draft belum dipublikasikan.
        $courses = Course::query()
            ->whereIn('status', ['open', 'closed'])
            ->withCount('enrollments')
            ->orderBy('name')
            ->get();

        $selectedCourse = old('course_id', $request->query('course'));
        $registeredParticipant = session('registered_participant_id')
            ? Participant::find(session('registered_participant_id'))
            : null;

        return view('registration.create', compact(
            'courses',
            'selectedCourse',
            'registeredParticipant'
        ));
    }

    public function store(PublicRegistrationRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $newPhoto = null;
        $photoUsed = false;

        if ($request->hasFile('photo')) {
            $uploadedPath = $this->photos->store($request->file('photo'));

            if (is_string($uploadedPath) && $uploadedPath !== '') {
                $newPhoto = $uploadedPath;
            }
        }

        try {
            $result = DB::transaction(function () use ($data, &$newPhoto, &$photoUsed) {
                // Kunci baris course agar dua pendaftar bersamaan tidak merebut kursi terakhir.
                $course = Course::query()
                    ->whereKey($data['course_id'])
                    ->where('status', 'open')
                    ->lockForUpdate()
                    ->first();

                if (! $course) {
                    return ['errors' => ['course_id' => 'Pendaftaran course ini ditutup atau course tidak ditemukan.']];
                }

                if ($course->enrollments()->count() >= $course->quota) {
                    return ['errors' => ['course_id' => 'Kuota course ini sudah penuh.']];
                }

                $participant = Participant::where('email', $data['email'])->first();
                $isNew = $participant === null;

                if ($isNew) {
                    // Email baru -> Participant baru.
                    $participant = Participant::create([
                        'name'  => $data['name'],
                        'email' => $data['email'],
                        'phone' => $data['phone'] ?? null,
                        'photo' => $newPhoto,
                    ]);
                    $photoUsed = $newPhoto !== null;
                } else {
                    if (Enrollment::where('participant_id', $participant->id)
                        ->where('course_id', $course->id)
                        ->exists()) {
                        return ['errors' => ['email' => 'Email ini sudah terdaftar pada course tersebut.']];
                    }

                    // Email lama -> Participant lama dipakai. Data yang sudah ada TIDAK ditimpa
                    // (visitor anonim tidak boleh mengubah data/foto orang lain); hanya kolom
                    // yang masih kosong yang dilengkapi. Ganti foto dilakukan staff lewat menu Participant.
                    $fill = [];

                    if (! $participant->phone && ! empty($data['phone'])) {
                        $fill['phone'] = $data['phone'];
                    }

                    if (! $participant->hasPhoto() && $newPhoto !== null) {
                        $fill['photo'] = $newPhoto;
                        $photoUsed = true;
                    }

                    if ($fill !== []) {
                        $participant->update($fill);
                    }
                }

                Enrollment::create([
                    'participant_id' => $participant->id,
                    'course_id'      => $course->id,
                    'status'         => 'registered',
                ]);

                $enrollment = Enrollment::where('participant_id', $participant->id)
                    ->where('course_id', $course->id)
                    ->first();

                return compact('participant', 'course', 'isNew', 'enrollment');
            });
        } catch (Throwable $e) {
            if ($newPhoto !== null && ! $photoUsed) {
                $this->photos->delete($newPhoto);
            }

            if ($e instanceof UniqueConstraintViolationException) {
                return back()->withInput()->withErrors([
                    'email' => 'Email ini sudah terdaftar pada course tersebut.',
                ]);
            }

            if ($e instanceof QueryException) {
                report($e);

                return back()->withInput()->withErrors([
                    'general' => 'Gagal menyimpan data pendaftaran ke database: '.$e->getMessage(),
                ]);
            }

            throw $e;
        }

        if (isset($result['errors'])) {
            if ($newPhoto !== null && ! $photoUsed) {
                $this->photos->delete($newPhoto);
            }

            return back()->withInput()->withErrors($result['errors']);
        }

        // Pendaftaran publik dicatat tanpa user (Visitor tidak login).
        ActivityLogger::created(
            'Enrollment',
            $result['enrollment']?->id,
            "Pendaftaran publik: {$result['participant']->name} ke Course {$result['course']->name}."
        );

        $message = $result['isNew']
            ? "Pendaftaran berhasil. {$result['participant']->name} terdaftar pada course {$result['course']->name}."
            : "Pendaftaran berhasil. Email sudah dikenal, data participant lama digunakan untuk course {$result['course']->name}.";

        return redirect()
            ->route('registration.create')
            ->with('success', $message)
            ->with('registered_participant_id', $result['participant']->id);
    }
}
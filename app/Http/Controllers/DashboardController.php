<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Participant;
use App\Services\DashboardAnalytics;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Dashboard personal. Admin & Operator juga melihat ringkasan data operasional
     * (Course, Participant, Enrollment); user biasa hanya melihat informasi akunnya.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        $stats = null;
        $analytics = null;

        if ($user->isStaff()) {
            $stats = [
                'courses' => Course::count(),
                'open' => Course::where('status', 'open')->count(),
                'participants' => Participant::count(),
                'enrollments' => Enrollment::count(),
            ];

            // UAS Project Akhir 16 - KPI dan grafik dari query database.
            $analytics = app(DashboardAnalytics::class)->summary();
        }

        return view('dashboard', compact('user', 'stats', 'analytics'));
    }
}

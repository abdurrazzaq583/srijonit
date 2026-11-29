<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\Location;
use App\Models\Setting;
use App\Models\TuitionJob;
use App\Models\Tutor;
use App\Models\User;
use Illuminate\Http\Request;

class PublicController extends Controller
{
    private const FREE_APPLIES_PER_MONTH = 50;

    private const APPLY_PACK_MIN = 50;

    public function index()
    {
        $user = auth()->user();
        $this->grantMonthlyApplies($user);

        $jobs = TuitionJob::query()
            ->where('is_active', true)
            ->latest()
            ->get()
            ->map(fn (TuitionJob $job) => $this->jobToArray($job));

        $isGuest = ! $user;

        $tutors = Tutor::query()
            ->where('is_active', true)
            ->latest()
            ->get()
            ->map(function (Tutor $tutor) use ($isGuest) {
                $tutor = $this->tutorToArray($tutor);

                if ($isGuest) {
                    $tutor['photo'] = null;
                    $tutor['photoLocked'] = true;
                    $tutor['voiceIntroText'] = null;
                    $tutor['videoIntroUrl'] = null;
                    $tutor['videoLocked'] = true;
                }

                return $tutor;
            });

        $unlocked = collect(session('unlocked_jobs', []));

        $jobs = $jobs->map(function ($job) use ($unlocked, $user, $isGuest) {
            $job['unlocked'] = $isGuest ? false : $unlocked->contains($job['id']);
            $job['parentPhone'] = ($job['unlocked'] && $job['parentPhone']) ? $job['parentPhone'] : null;
            $job['phoneLocked'] = $job['parentPhone'] === null;
            $job['mine'] = $user && $job['ownerId'] === $user->id;

            return $job;
        });

        $appliedIds = $user
            ? Application::query()->where('user_id', $user->id)->pluck('tuition_job_id')->all()
            : [];

        return view('public.index', [
            'jobs'       => $jobs,
            'tutors'     => $tutors,
            'locations'  => Location::grouped(),
            'credits'    => (int) ($user->credits ?? 0),
            'applyCredits'   => (int) ($user->apply_credits ?? 0),
            'freeApplies'    => (int) ($user->free_applies_left ?? 0),
            'applyRemaining' => $user ? $user->applyRemaining() : 0,
            'applyFee'   => (int) Setting::get('apply_fee', 10),
            'unlockFee'  => (int) Setting::get('unlock_fee', 15),
            'appliedIds' => $appliedIds,
        ]);
    }

    public function postJob(Request $request)
    {
        $data = $request->validate([
            'student_class'    => ['required', 'string', 'max:120'],
            'medium'           => ['required', 'string', 'max:60'],
            'subjects'         => ['required', 'string', 'max:200'],
            'city'             => ['required', 'string', 'max:80'],
            'thana'            => ['required', 'string', 'max:80'],
            'salary'           => ['required', 'string', 'max:80'],
            'days'             => ['required', 'string', 'max:80'],
            'parent_phone'     => ['required', 'string', 'max:20'],
            'parent_name'      => ['nullable', 'string', 'max:120'],
            'preferred_gender' => ['nullable', 'string', 'max:120'],
            'preferred_uni'    => ['nullable', 'string', 'max:160'],
        ]);

        $data['user_id'] = $request->user()->id;
        $data['title'] = $data['student_class'] . ' - ' . $data['subjects'];
        $data['specific_location'] = $data['thana'] . ', ' . $data['city'];
        $data['parent_name'] = $data['parent_name'] ?? 'আপনি (অভিভাবক)';
        $data['preferred_gender'] = $data['preferred_gender'] ?? 'যেকোনো শিক্ষক';
        $data['is_active'] = true;

        $job = TuitionJob::create($data);

        return response()->json([
            'ok'  => true,
            'job' => $this->jobToArray($job),
        ]);
    }

    public function apply(Request $request, TuitionJob $job)
    {
        $user = $request->user();
        $this->grantMonthlyApplies($user);

        $data = $request->validate([
            'applicant_name'  => ['nullable', 'string', 'max:120'],
            'applicant_phone' => ['nullable', 'string', 'max:20'],
        ]);

        $useFree = $user->free_applies_left > 0;

        if (! $useFree && $user->apply_credits < 1) {
            return response()->json(['ok' => false, 'error' => __('app.js.no_apply_left')], 422);
        }

        Application::create([
            'tuition_job_id'  => $job->id,
            'user_id'         => $user->id,
            'applicant_name'  => $data['applicant_name'] ?? $user->name,
            'applicant_phone' => $data['applicant_phone'] ?? ($user->phone ?? 'N/A'),
            'status'          => 'pending',
        ]);

        if ($useFree) {
            $user->decrement('free_applies_left');
        } else {
            $user->decrement('apply_credits');
        }

        $user = $user->fresh();

        return response()->json([
            'ok'             => true,
            'freeApplies'    => $user->free_applies_left,
            'applyCredits'   => $user->apply_credits,
            'applyRemaining' => $user->applyRemaining(),
        ]);
    }

    public function buyApplyCredits(Request $request)
    {
        $data = $request->validate([
            'count' => ['required', 'integer', 'min:' . self::APPLY_PACK_MIN, 'max:100000'],
            'price' => ['nullable', 'string', 'max:40'],
        ]);

        $user = $request->user();
        $this->grantMonthlyApplies($user);
        $user->increment('apply_credits', $data['count']);
        $user = $user->fresh();

        return response()->json([
            'ok'             => true,
            'freeApplies'    => $user->free_applies_left,
            'applyCredits'   => $user->apply_credits,
            'applyRemaining' => $user->applyRemaining(),
        ]);
    }

    private function grantMonthlyApplies(?User $user): void
    {
        if (! $user) {
            return;
        }

        $month = now()->format('Y-m');

        if ($user->free_applies_month !== $month) {
            $user->forceFill([
                'free_applies_left' => self::FREE_APPLIES_PER_MONTH,
                'free_applies_month' => $month,
            ])->save();
        }
    }

    public function unlock(Request $request, TuitionJob $job)
    {
        $user = $request->user();
        $fee = (int) Setting::get('unlock_fee', 15);
        $unlocked = session('unlocked_jobs', []);

        if (in_array($job->id, $unlocked, true)) {
            return response()->json([
                'ok'      => true,
                'phone'   => $job->parent_phone,
                'credits' => $user->credits,
            ]);
        }

        if ($user->credits < $fee) {
            return response()->json(['ok' => false, 'error' => 'আনলক করতে ' . $fee . ' কয়েন প্রয়োজন।'], 422);
        }

        $unlocked[] = $job->id;
        session(['unlocked_jobs' => $unlocked]);
        $user->decrement('credits', $fee);

        return response()->json([
            'ok'      => true,
            'phone'   => $job->parent_phone,
            'credits' => $user->fresh()->credits,
        ]);
    }

    public function wallet(Request $request)
    {
        $data = $request->validate([
            'coins' => ['required', 'integer', 'min:1', 'max:100000'],
            'price' => ['nullable', 'string', 'max:40'],
        ]);

        $user = $request->user();
        $user->increment('credits', $data['coins']);

        return response()->json(['ok' => true, 'credits' => $user->fresh()->credits]);
    }

    private function jobToArray(TuitionJob $job): array
    {
        return [
            'id'               => $job->id,
            'ownerId'          => $job->user_id,
            'title'            => $job->title,
            'studentClass'     => $job->student_class,
            'medium'           => $job->medium,
            'subjects'         => $job->subjects,
            'days'             => $job->days,
            'city'             => $job->city,
            'thana'            => $job->thana,
            'specificLocation' => $job->specific_location,
            'salary'           => $job->salary,
            'preferredGender'  => $job->preferred_gender,
            'preferredUni'     => $job->preferred_uni,
            'parentName'       => $job->parent_name,
            'parentPhone'      => $job->parent_phone,
            'datePosted'       => optional($job->created_at)->diffForHumans(),
            'unlocked'         => false,
            'phoneLocked'      => true,
            'mine'             => false,
        ];
    }

    private function tutorToArray(Tutor $tutor): array
    {
        return [
            'id'               => $tutor->id,
            'name'             => $tutor->name,
            'gender'           => $tutor->gender,
            'university'       => $tutor->university,
            'department'       => $tutor->department,
            'city'             => $tutor->city,
            'thana'            => $tutor->thana,
            'areaDetails'      => $tutor->area_details,
            'mediumExperience' => $tutor->medium_experience,
            'subjects'         => $tutor->subjects,
            'classes'          => $tutor->classes,
            'expectedSalary'   => $tutor->expected_salary,
            'rating'           => $tutor->rating,
            'verified'         => (bool) $tutor->verified,
            'voiceIntroText'   => $tutor->voice_intro_text,
            'videoIntroUrl'    => $tutor->video_intro_url,
            'videoLocked'      => false,
            'photo'            => $tutor->photo,
            'photoLocked'      => false,
        ];
    }
}

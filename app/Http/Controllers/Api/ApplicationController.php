<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Application\StoreApplicationRequest;
use App\Http\Requests\Application\UpdateApplicationStatusRequest;
use App\Mail\ApplicationStatusUpdatedMail;
use App\Mail\NewApplicationMail;
use App\Models\Application;
use App\Models\JobListing;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class ApplicationController extends Controller
{
    public function store(StoreApplicationRequest $request, JobListing $jobListing): JsonResponse
    {
        if ($jobListing->status !== 'published') {
            return response()->json(['message' => 'This job is no longer accepting applications.'], 422);
        }

        $alreadyApplied = Application::where('job_listing_id', $jobListing->id)
            ->where('user_id', $request->user()->id)
            ->exists();

        if ($alreadyApplied) {
            return response()->json(['message' => 'You have already applied for this job.'], 422);
        }

        $cvPath = $request->file('cv')->store('cvs', 'public');

        $application = Application::create([
            'job_listing_id' => $jobListing->id,
            'user_id' => $request->user()->id,
            'cv_path' => $cvPath,
            'cover_letter' => $request->cover_letter,
        ]);

        $application->load('jobListing.company.user', 'user');
        Mail::to($application->jobListing->company->user->email)
            ->queue(new NewApplicationMail($application));

        return response()->json($application, 201);
    }

    public function jobApplicants(Request $request, JobListing $jobListing): JsonResponse
    {
        if ($request->user()->company?->id !== $jobListing->company_id) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        $applications = $jobListing->applications()
            ->with('user.profile')
            ->latest()
            ->paginate(10);

        return response()->json($applications);
    }

    public function updateStatus(UpdateApplicationStatusRequest $request, Application $application): JsonResponse
    {
        $this->authorize('updateStatus', $application);

        $application->update(['status' => $request->status]);
        $application->load('user', 'jobListing.company');

        Mail::to($application->user->email)
            ->queue(new ApplicationStatusUpdatedMail($application));

        return response()->json($application->fresh('user.profile', 'jobListing'));
    }

    public function myApplications(Request $request): JsonResponse
    {
        $applications = $request->user()
            ->applications()
            ->with('jobListing.company')
            ->latest()
            ->paginate(10);

        return response()->json($applications);
    }
}

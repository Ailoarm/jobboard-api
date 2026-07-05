<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Job\StoreJobRequest;
use App\Http\Requests\Job\UpdateJobRequest;
use App\Models\JobListing;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class JobListingController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $jobs = JobListing::with('company')
            ->published()
            ->filter($request->only(['search', 'type', 'category', 'location']))
            ->latest()
            ->paginate(10);

        return response()->json($jobs);
    }

    public function show(JobListing $jobListing): JsonResponse
    {
        if ($jobListing->status !== 'published') {
            return response()->json(['message' => 'Job not found.'], 404);
        }

        return response()->json($jobListing->load('company'));
    }

    public function store(StoreJobRequest $request): JsonResponse
    {
        $company = $request->user()->company;

        if (!$company) {
            return response()->json(['message' => 'Create a company profile first.'], 422);
        }

        $job = $company->jobListings()->create($request->validated());

        return response()->json($job->load('company'), 201);
    }

    public function update(UpdateJobRequest $request, JobListing $jobListing): JsonResponse
    {
        $this->authorize('update', $jobListing);

        $jobListing->update($request->validated());

        return response()->json($jobListing->fresh('company'));
    }

    public function destroy(Request $request, JobListing $jobListing): JsonResponse
    {
        $this->authorize('delete', $jobListing);

        $jobListing->delete();

        return response()->json(['message' => 'Job deleted.']);
    }

    public function showOwn(Request $request, JobListing $jobListing): JsonResponse
    {
        $this->authorize('update', $jobListing);

        return response()->json($jobListing->load('company'));
    }

    public function myJobs(Request $request): JsonResponse
    {
        $company = $request->user()->company;

        if (!$company) {
            return response()->json(['data' => []]);
        }

        $jobs = $company->jobListings()
            ->withCount('applications')
            ->latest()
            ->paginate(10);

        return response()->json($jobs);
    }
}

<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CourseRequest;
use App\Models\Course;
use App\Services\CourseService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Throwable;

class CourseController extends Controller
{
    public function __construct(private CourseService $courses) {}

    public function index()
    {
        try {
            return response()->json([
                'status' => true,
                'message' => __('api.courseList'),
                'data' => Course::all(),
            ]);
        } catch (Throwable $e) {
            return $this->failure($e);
        }
    }

    public function store(CourseRequest $request)
    {
        try {
            $course = $this->courses->save($request->validated());

            return response()->json([
                'status' => true,
                'message' => __('api.courseCreated'),
                'data' => $course,
            ]);
        } catch (Throwable $e) {
            return $this->failure($e);
        }
    }

    public function show(string $id)
    {
        try {
            $course = Course::findOrFail($id);

            return response()->json([
                'status' => true,
                'message' => __('api.courseDetails'),
                'data' => $course,
            ]);
        } catch (Throwable $e) {
            return $this->failure($e);
        }
    }

    public function update(CourseRequest $request, string $id)
    {
        try {
            $course = $this->courses->save($request->validated(), $id);

            return response()->json([
                'status' => true,
                'message' => __('api.courseUpdated'),
                'data' => $course,
            ]);
        } catch (Throwable $e) {
            return $this->failure($e);
        }
    }

    public function destroy(string $id)
    {
        try {
            app(\App\Services\AcademicDeletionService::class)->deleteCourse($id);

            return response()->json([
                'status' => true,
                'message' => __('api.courseDeleted'),
            ]);
        } catch (Throwable $e) {
            return $this->failure($e);
        }
    }

    public function getActiveCourses(\App\Services\RegistrationCatalogue $catalogue)
    {
        try {
            return response()->json($catalogue->response(auth()->user()));
        } catch (Throwable $e) {
            return $this->failure($e);
        }
    }

    private function failure(Throwable $e)
    {
        if ($e instanceof \Illuminate\Validation\ValidationException) throw $e;
        if ($e instanceof ModelNotFoundException) {
            return response()->json([
                'status' => false,
                'message' => __('api.courseNotFound'),
            ], 404);
        }

        report($e);

        return response()->json([
            'status' => false,
            'message' => __('api.courseRequestFailed'),
        ], 500);
    }
}

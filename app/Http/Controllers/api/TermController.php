<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Http\Requests\TermRequest;
use App\Models\Term;
use App\Services\TermService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\ValidationException;
use Throwable;
use Illuminate\Http\Request;

class TermController extends Controller
{
    public function __construct(private TermService $terms) {}

    public function index(Request $request)
    {
        $request->validate(['include_archived' => 'sometimes|boolean']);
        return $this->respond(fn () => response()->json([
            'status' => true, 'message' => __('api.termList'), 'terms' => Term::query()->when($request->boolean('include_archived'), fn ($query) => $query->withTrashed())->get(),
        ]));
    }

    public function store(TermRequest $request)
    {
        return $this->respond(fn () => response()->json([
            'status' => true, 'message' => __('api.termCreated'), 'term' => $this->terms->save($request->validated()),
        ], 201));
    }

    public function show(string $id)
    {
        return $this->respond(fn () => response()->json([
            'status' => true, 'message' => __('api.termDetails'), 'term' => Term::findOrFail($id),
        ]));
    }

    public function update(TermRequest $request, string $id)
    {
        return $this->respond(fn () => response()->json([
            'status' => true, 'message' => __('api.termUpdated'), 'term' => $this->terms->save($request->validated(), $id),
        ]));
    }

    public function destroy(string $id)
    {
        return $this->respond(function () use ($id) {
            app(\App\Services\AcademicDeletionService::class)->deleteTerm($id);

            return response()->json(['status' => true, 'message' => __('api.termDeleted')]);
        });
    }

    private function respond(callable $action)
    {
        try {
            return $action();
        } catch (ModelNotFoundException | ValidationException $e) {
            throw $e;
        } catch (Throwable $e) {
            report($e);

            return response()->json(['status' => false, 'message' => __('api.termRequestFailed')], 500);
        }
    }
}

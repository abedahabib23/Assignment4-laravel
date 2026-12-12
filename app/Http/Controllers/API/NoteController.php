<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\NoteRequest;
use App\Models\Note;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class NoteController extends Controller
{
    use ApiResponse;
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
     // The JSON embeds the related task together with its tags and notes (existing API contract).
     $notes = Note::with(['task.tags', 'task.notes'])->paginate(10);
return $this->successResponse([
    'data' => $notes->items(),
    'meta' => [
        'current_page' => $notes->currentPage(),
        'per_page' => $notes->perPage(),
        'total' => $notes->total(),
        'last_page' => $notes->lastPage(),
    ]
], 'Notes retrieved successfully');

    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(NoteRequest $request)
    {
        $note = Note::create($request->validated());
        return $this->successResponse($note , 'Note created successfully', 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
            $note = Note::with(['task.tags', 'task.notes'])->find($id);

    if (!$note) {
        return $this->errorResponse('Note not found', 404);
    }

    return $this->successResponse($note, 'Note retrieved successfully');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(NoteRequest $request,Note $note)
    {
         $note->update($request->validated());
        return response()->json($note);

    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Note $note)
    {
        $note->delete();
    return $this->successResponse(null, 'Note deleted successfully');
    }
}

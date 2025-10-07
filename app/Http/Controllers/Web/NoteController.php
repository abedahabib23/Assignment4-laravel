<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\NoteRequest;
use App\Models\Note;
use App\Models\Task;
use Illuminate\Http\Request;

class NoteController extends Controller
{
     /**
     * Display a listing of the notes.
     */
    // public function index()
    // {
    //     $notes = Note::with('task')->latest()->paginate(10);
    //     return view('notes.index', compact('notes'));
    // }

    /**
     * Show the form for creating a new note.
     */
    // public function create()
    // {
    //     $tasks = Task::all();
    //     return view('notes.create', compact('tasks'));
    // }

    /**
     * Store a newly created note in storage.
     */
    public function store(NoteRequest $request)
    {
        Note::create($request->validated());

        return redirect()->back()->with('success', 'Note created successfully.');
    }

    /**
     * Display the specified note.
     */
    // public function show(Note $note)
    // {
    //     return view('notes.show', compact('note'));
    // }

    /**
     * Show the form for editing the specified note.
     */
    // public function edit(Note $note)
    // {
    //     $tasks = Task::all();
    //     return view('notes.edit', compact('note', 'tasks'));
    // }

    /**
     * Update the specified note in storage.
     */
    public function update(NoteRequest $request, Note $note)
    {
        $note->update($request->validated());

        return redirect()->back()->with('success', 'Note updated successfully.');
    }

    /**
     * Remove the specified note from storage.
     */
    public function destroy(Note $note)
    {
        $note->delete();
        return redirect()->back()->with('success', 'Note deleted successfully.');
    }
}

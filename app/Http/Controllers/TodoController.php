<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Todo;
use App\Services\FirebaseService;

class TodoController extends Controller
{
    protected $firebaseService;

    public function __construct(FirebaseService $firebaseService)
    {
        $this->firebaseService = $firebaseService;
    }


   public function index(Request $request)
    {
        try {
            $todos = Todo::select('id', 'title', 'description', 'status', 'is_completed')
                         ->get()
                         ->toArray();

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Todo Fetched Successfully',
                    'todos'   => $todos
                ]);
            }

            return view('welcome', ['todos' => $todos]);
        } catch (\Exception $e) {
            \Log::error('Index Method => ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function createTodo(Request $request)
    {
        try {
            $request->validate([
                'title'       => 'required|string',
                'description' => 'nullable|string'
            ]);

          
            $title       = $request->input('title');
            $description = $request->input('description');

            $todo = Todo::create([
                'title'        => $title,
                'description'  => $description,
                'is_completed' => false,
                'status'       => 'todo',
                'created_at'   => now()
            ]);

            $this->firebaseService->syncTodo($todo->id, $todo->toArray());

            \Log::debug('Todo => ' . json_encode($todo));

            if ($todo) {
                return response()->json([
                    'success' => true,
                    'message' => 'Todo Created Successfully',
                    'data'    => $todo
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Something Went Wrong',
                ]);
            }
        } catch (\Exception $e) {
            \Log::error('Save Method => ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ]);
        }
    }

    public function destroy($todoId)
    {
        try {
            $todo = Todo::find($todoId);
            if (!$todo) {
                return response()->json([
                    'success' => false,
                    'message' => 'Todo Not Found',
                ]);
            }
    
            $todo->delete();

            $this->firebaseService->deleteTodo($todoId);

            return response()->json([
                'success' => true,
                'message' => 'Todo Deleted Successfully',
            ]);
        } catch (\Exception $e) {
            \Log::error('Delete Method => ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ]);
        }
    }

    public function update(Request $request, Todo $todo)
{
    try {
        $request->validate([
            'title'        => 'required|string',
            'description'  => 'required|string',
            'status'       => 'nullable|in:todo,complete,ongoing',   // <-- no longer required
            'is_completed' => 'required|boolean'
        ]);

        $todo->title        = trim($request->input('title'));
        $todo->description  = trim($request->input('description'));
        $todo->status       = $request->input('status') ? trim($request->input('status')) : $todo->status;
        $todo->is_completed = $request->input('is_completed');
        $todo->save();

         $this->firebaseService->syncTodo($todo->id, $todo->toArray());

        \Log::debug('Updated Todo => ' . json_encode($todo));

        return response()->json([
            'success' => true,
            'message' => 'Todo Updated Successfully',
        ]);
    } catch (\Exception $e) {
        \Log::error('Update Method => ' . $e->getMessage());
        return response()->json([
            'success' => false,
            'message' => $e->getMessage(),
        ]);
    }
}

    public function statusUpdate(Request $request, Todo $todo)
    {
        try {
            $request->validate([
                'status' => 'required|in:todo,complete,ongoing',
            ]);

            $status = trim($request->input('status'));

            $updateData = match ($status) {
                'complete' => ['status' => 'complete', 'is_completed' => true,  'updated_at' => now()],
                'todo'     => ['status' => 'todo',     'is_completed' => false, 'updated_at' => now()],
                'ongoing'  => ['status' => 'ongoing',  'is_completed' => false, 'updated_at' => now()],
            };

            $todo->update($updateData);

             $this->firebaseService->syncTodo($todo->id, $todo->toArray());

            return response()->json([
                'success' => true,
                'message' => 'Status Changed Successfully',
            ]);
        } catch (\Exception $e) {
            \Log::error('Status Method => ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ]);
        }
    }
}
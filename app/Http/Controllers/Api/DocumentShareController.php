<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\DocumentShare;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\Rule;

class DocumentShareController extends Controller
{
    // Share a document with another user
    public function store(Request $request, Document $document): JsonResponse
    {
        if ($document->user_id !== $request->user()->id) {
            abort(403, 'Only the document owner can share this document.');
        }

        $validated = $request->validate([
            'email' => ['required', 'email', 'exists:users,email'],
            'permission' => ['required', Rule::in(['viewer', 'editor'])],
        ]);

        $sharedUser = User::where('email', $validated['email'])->firstOrFail();

        if ($sharedUser->id === $document->user_id) {
            return response()->json([
                'success' => false,
                'message' => 'You cannot share a document with yourself.',
            ], 422);
        }

        $share = DocumentShare::updateOrCreate(
            [
                'document_id' => $document->id,
                'user_id' => $sharedUser->id,
            ],
            [
                'permission' => $validated['permission'],
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Document shared successfully.',
            'share' => $share->load('user:id,name,email'),
        ], 201);
    }

    // List users who have access to a document
    public function index(Request $request, Document $document): JsonResponse
    {
        if ($document->user_id !== $request->user()->id) {
            abort(403, 'Only the document owner can view sharing details.');
        }

        return response()->json([
            'success' => true,
            'shares' => $document->shares()
                ->with('user:id,name,email')
                ->get(),
        ]);
    }

    // Change a user's permission
    public function update(
        Request $request,
        Document $document,
        DocumentShare $share
    ): JsonResponse {
        if ($document->user_id !== $request->user()->id) {
            abort(403, 'Only the document owner can change permissions.');
        }

        if ($share->document_id !== $document->id) {
            abort(404);
        }

        $validated = $request->validate([
            'permission' => ['required', Rule::in(['viewer', 'editor'])],
        ]);

        $share->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Permission updated successfully.',
            'share' => $share->load('user:id,name,email'),
        ]);
    }

    // Remove a user's access
    public function destroy(
        Request $request,
        Document $document,
        DocumentShare $share
    ): JsonResponse {
        if ($document->user_id !== $request->user()->id) {
            abort(403, 'Only the document owner can remove access.');
        }

        if ($share->document_id !== $document->id) {
            abort(404);
        }

        $share->delete();

        return response()->json([
            'success' => true,
            'message' => 'Document access removed successfully.',
        ]);
    }
}

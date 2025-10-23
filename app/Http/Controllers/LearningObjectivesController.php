<?php
namespace App\Http\Controllers;

use App\Models\LearningObjective;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class LearningObjectivesController extends Controller
{
    /**
     * Set learning objectives (array of strings).
     * Replaces previous objectives if already set.
     */
    public function setLearningObjectives(Request $request)
    {
        $user = $request->user();

        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $data      = $request->only(['objectives']);
        $validator = Validator::make($data, [
            'objectives'   => ['required', 'array', 'min:1'],
            'objectives.*' => ['required', 'string', 'max:255'],
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // Delete previous objectives for this user
        $user->learningObjectives()->delete();

        // Create new objectives
        foreach ($data['objectives'] as $objective) {
            LearningObjective::create([
                'user_id'   => $user->id,
                'objective' => $objective,
            ]);
        }

        return response()->json([
            'message'    => 'Learning objectives set successfully.',
            'objectives' => $user->learningObjectives()->pluck('objective')->toArray(),
        ], 201);
    }

    /**
     * Get user's learning objectives.
     */
    public function getLearningObjectives(Request $request)
    {
        $user = $request->user();

        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $objectives = $user->learningObjectives()->pluck('objective')->toArray();

        return response()->json(['objectives' => $objectives]);
    }
}

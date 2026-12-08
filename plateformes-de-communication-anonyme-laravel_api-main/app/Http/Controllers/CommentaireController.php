<?php

namespace App\Http\Controllers;
use App\Services\AiModerationService;

use Illuminate\Http\Request;
use App\Models\Commentaire;
use App\Models\Post;
use App\Models\Notification;

class CommentaireController extends Controller
{
    // 🔹 Liste des commentaires d’un post
    public function index($post_id)
    {
        $commentaires = Commentaire::with('user')
            ->where('post_id', $post_id)
            ->latest()
            ->get();

        return response()->json($commentaires);
    }

    // 🔹 Ajouter un commentaire
public function store(Request $request, $post_id, AiModerationService $ai)
{
    $request->validate(['contenu' => 'required|string|max:2000']);

    $user = $request->user();
    $post = Post::findOrFail($post_id);

  $result = $ai->analyze($request->contenu);

if ($result['action'] === 'reject') {
    $ai->alertIfNeeded($result, 'commentaire', $post->titre);

    return response()->json([
        'code'     => 'rejected',
        'category' => $result['category'],
        'message'  => $ai->rejectMessage($result, 'commentaire'),
    ], 422);
}
    if ($result['action'] === 'warn' && !$request->boolean('confirm_privacy')) {
        return response()->json([
            'code' => 'privacy_warning',
            'message' => 'Votre commentaire semble contenir une information personnelle. Voulez-vous le modifier ?',
        ], 409);
    }

    $commentaire = Commentaire::create(array_merge([
        'contenu' => $request->contenu,
        'user_id' => $user->id,
        'post_id' => $post_id,
    ], $ai->columns($result)));

    $ai->alertIfNeeded($result, 'commentaire', $post->titre);
    $commentaire->load('user');

    if (!$commentaire->is_hidden && $post->user_id !== $user->id) {
        Notification::create([
            'user_id' => $post->user_id,
            'from_user' => $user->pseudo,
            'post_title' => $post->titre,
            'type' => 'comment',
            'message' => 'a commenté votre post',
        ]);
    }

    return response()->json([
        'message' => $result['action'] === 'publish'
            ? 'Commentaire ajouté'
            : 'Votre commentaire est en attente de validation.',
        'commentaire' => $commentaire,
        'ai_action' => $result['action'],
    ], 201);
}

    // 🔹 Modifier un commentaire
    public function update(Request $request, $id)
    {
        $commentaire = Commentaire::findOrFail($id);

        if ($commentaire->user_id !== $request->user()->id) {
            return response()->json(['error' => 'Non autorisé'], 403);
        }

        $request->validate([
            'contenu' => 'required|string'
        ]);

        $commentaire->update([
            'contenu' => $request->contenu
        ]);

        return response()->json([
            'message' => 'Commentaire modifié',
            'commentaire' => $commentaire
        ]);
    }

    // 🔹 Supprimer un commentaire
    public function destroy(Request $request, $id)
    {
        $commentaire = Commentaire::findOrFail($id);

        if (
            $commentaire->user_id !== $request->user()->id &&
            $request->user()->role !== 'admin'
        ) {
            return response()->json(['error' => 'Non autorisé'], 403);
        }

        $commentaire->delete();

        return response()->json([
            'message' => 'Commentaire supprimé'
        ]);
    }
}
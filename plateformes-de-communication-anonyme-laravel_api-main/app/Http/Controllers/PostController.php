<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Models\Post;
use App\Services\AiModerationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PostController extends Controller
{
    /** Le rôle est-il admin ou modérateur ? */
    private function isStaff(?object $user): bool
    {
        return $user && in_array($user->role, ['admin', 'moderateur']);
    }

    // 🔹 Liste tous les posts (les posts/commentaires masqués ne sont visibles que par le staff et leur auteur)
    public function index(Request $request)
    {
        $user    = $request->user('sanctum');
        $isStaff = $this->isStaff($user);
        $userId  = $user?->id;

        $posts = Post::with([
                'user', 'categorie', 'reactions',
                'commentaires' => function ($q) use ($isStaff, $userId) {
                    if (!$isStaff) {
                        $q->where(fn ($q) => $q->where('is_hidden', false)->orWhere('user_id', $userId));
                    }
                },
                'commentaires.user',
            ])
            ->when(!$isStaff, fn ($q) => $q->where(
                fn ($q) => $q->where('is_hidden', false)->orWhere('user_id', $userId)
            ))
            ->latest()
            ->get();

        return response()->json($posts);
    }

    // 🔹 Afficher un post spécifique
    public function show(Request $request, $id)
    {
        $user    = $request->user('sanctum');
        $isStaff = $this->isStaff($user);
        $userId  = $user?->id;

        $post = Post::with([
                'user', 'categorie', 'reactions',
                'commentaires' => function ($q) use ($isStaff, $userId) {
                    if (!$isStaff) {
                        $q->where(fn ($q) => $q->where('is_hidden', false)->orWhere('user_id', $userId));
                    }
                },
                'commentaires.user',
            ])
            ->findOrFail($id);

        if ($post->is_hidden && !$isStaff && $post->user_id !== $userId) {
            abort(404);
        }

        return response()->json($post);
    }

    // 🔹 Créer un nouveau post (avec modération IA)
    public function store(Request $request, AiModerationService $ai)
    {
        $request->validate([
            'titre' => 'required|string|max:255',
            'contenu' => 'required|string|max:5000',
            'categorie_id' => 'required|exists:categories,id',
            'image' => 'nullable|image|max:2048'
        ]);

        $result = $ai->analyze($request->contenu, $request->titre);

        // Insulte, menace, spam : publication refusée, rien n'est enregistré
        if ($result['action'] === 'reject') {
            $ai->alertIfNeeded($result, 'post', $request->titre);

            return response()->json([
                'code'     => 'rejected',
                'category' => $result['category'],
                'message'  => $ai->rejectMessage($result, 'post'),
            ], 422);
        }

        // Donnée personnelle : avertissement, l'utilisateur doit confirmer
        if ($result['action'] === 'warn' && !$request->boolean('confirm_privacy')) {
            return response()->json([
                'code'    => 'privacy_warning',
                'message' => 'Votre texte semble contenir une information personnelle (numéro, e-mail...). '
                           . 'Sur une plateforme anonyme, cela peut vous identifier. Voulez-vous le modifier ?',
            ], 409);
        }

        $imagePath = $request->hasFile('image')
            ? $request->file('image')->store('posts', 'public')
            : null;

        $post = Post::create(array_merge([
            'titre' => $request->titre,
            'contenu' => $request->contenu,
            'categorie_id' => $request->categorie_id,
            'user_id' => $request->user()->id,
            'image' => $imagePath,
        ], $ai->columns($result)));

        // Détresse : le post est publié, mais les modérateurs sont alertés
        $ai->alertIfNeeded($result, 'post', $post->titre);

        return response()->json([
            'message' => 'Post créé avec succès',
            'post' => $post,
            'ai_action' => $result['action'],
        ], 201);
    }

    // 🔹 Mettre à jour un post (la modération s'applique aussi aux modifications)
    public function update(Request $request, $id, AiModerationService $ai)
    {
        $post = Post::findOrFail($id);

        if ($post->user_id !== $request->user()->id && $request->user()->role !== 'admin') {
            return response()->json(['error' => 'Non autorisé'], 403);
        }

        $request->validate([
            'titre' => 'sometimes|required|string|max:255',
            'contenu' => 'sometimes|required|string|max:5000',
            'categorie_id' => 'sometimes|required|exists:categories,id',
            'image' => 'nullable|image|max:2048'
        ]);

        // 🤖 Sans cela, on pourrait contourner la modération en éditant le post après coup
        if ($request->has('titre') || $request->has('contenu')) {
            $result = $ai->analyze(
                $request->input('contenu', $post->contenu),
                $request->input('titre', $post->titre)
            );

            if ($result['action'] === 'reject') {
                return response()->json([
                    'code'     => 'rejected',
                    'category' => $result['category'],
                    'message'  => $ai->rejectMessage($result, 'post'),
                ], 422);
            }

            if ($result['action'] === 'warn' && !$request->boolean('confirm_privacy')) {
                return response()->json([
                    'code'    => 'privacy_warning',
                    'message' => 'Votre texte semble contenir une information personnelle. Voulez-vous le modifier ?',
                ], 409);
            }

            $post->fill($ai->columns($result));
            $ai->alertIfNeeded($result, 'post', $request->input('titre', $post->titre));
        }

        if ($request->hasFile('image')) {
            if ($post->image) {
                Storage::disk('public')->delete($post->image);
            }
            $post->image = $request->file('image')->store('posts', 'public');
        }

        // 'image' est exclu : il est déjà géré ci-dessus
        $post->fill($request->only(['titre', 'contenu', 'categorie_id']));
        $post->save();

        return response()->json([
            'message' => 'Post mis à jour',
            'post' => $post
        ]);
    }

    // 🔹 Supprimer un post (auteur, admin ou modérateur)
    public function destroy(Request $request, $id)
    {
        $post = Post::findOrFail($id);

        if ($post->user_id !== $request->user()->id && !$this->isStaff($request->user())) {
            return response()->json(['error' => 'Non autorisé'], 403);
        }

        if ($post->image) {
            Storage::disk('public')->delete($post->image);
        }

        $post->delete();

        return response()->json(['message' => 'Post supprimé']);
    }

    // 🔹 Masquer / afficher (valide aussi un post marqué par l'IA)
    public function toggleHide(Request $request, $id)
    {
        abort_unless($this->isStaff($request->user()), 403);

        $post = Post::findOrFail($id);
        $post->is_hidden = !$post->is_hidden;

        // Le modérateur affiche un post marqué : il le valide
        if (!$post->is_hidden && in_array($post->ai_status, ['pending', 'blocked_temp', 'flagged'], true)) {
            $post->ai_status = 'approved';
        }

        $post->save();

        return response()->json(['message' => 'Statut mis à jour', 'is_hidden' => $post->is_hidden]);
    }

    // 🔹 Verrouiller / déverrouiller les commentaires
    public function toggleLock(Request $request, $id)
    {
        abort_unless($this->isStaff($request->user()), 403);

        $post = Post::findOrFail($id);
        $post->is_locked = !$post->is_locked;
        $post->save();

        return response()->json(['message' => 'Verrouillage mis à jour', 'is_locked' => $post->is_locked]);
    }

    // 🔹 Suppression par un admin / modérateur, avec notification à l'auteur
    public function deleteByUser(Request $request, $userId, $postId)
    {
        $authUser = $request->user();

        if (!$this->isStaff($authUser)) {
            return response()->json(['error' => 'Accès refusé'], 403);
        }

        $post = Post::where('id', $postId)
            ->where('user_id', $userId)
            ->first();

        if (!$post) {
            return response()->json(['error' => 'Post non trouvé'], 404);
        }

        Notification::create([
            'user_id' => $userId,
            'message' => 'Votre post a été supprimé par un admin/modérateur'
        ]);

        $post->delete();

        return response()->json(['message' => 'Post supprimé']);
    }
}
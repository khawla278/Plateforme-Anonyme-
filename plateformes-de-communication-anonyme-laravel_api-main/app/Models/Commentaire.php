<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Commentaire extends Model
{
   protected $fillable = [
    'contenu', 'user_id', 'post_id',
    'ai_status', 'ai_category', 'ai_score', 'ai_reason', 'is_hidden',
];

    // 🔗 Relation avec User
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // 🔗 Relation avec Post
    public function post()
    {
        return $this->belongsTo(Post::class);
    }
}
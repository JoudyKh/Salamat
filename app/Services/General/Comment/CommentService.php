<?php

namespace App\Services\General\Comment;
use Illuminate\Support\Facades\Auth;

use App\Models\Comment;

class CommentService
{
   
        public function createPlatformComment(string $body)
        {
            return Comment::create([
                'body' => $body,
                'commentable_type' => 'platform',
                'commentable_id' => 0,
                'user_id' => Auth::id(),
            ]);
        }
    
        public function createModelComment(string $body, $model)
        {
            return $model->comments()->create([
                'body' => $body,
                'user_id' => Auth::id(),
            ]);
        }
    
        public function getPlatformComments()
        {
            return Comment::where('commentable_type', 'platform')->with(['user:id,username,gender', 'user.images'])->get();
        }
    
        public function getModelComments($model)
        {
            return $model->comments()->with(['user:id,username,gender', 'user.images'])->get();
        }

        
        public function deleteComment(int $commentId): bool
        {
            $comment = Comment::find($commentId);
    
            if (!$comment) {
                return false;
            }
    
            // if ($comment->user_id !== Auth::id()) {
                
            //     return false; 
            // }

            if ($comment->user_id !== Auth::id() && !request()->is('*admin*')) {
                return false;
            }
          
            
            
    
            return $comment->delete();
        }
    
    
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;


class Task extends Model
{

        use SoftDeletes;

        protected $fillable = ['title', 'description', 'is_completed','user_id'];


        protected $dates = ['deleted_at'];


        public function notes()
        {
            return $this->hasMany(Note::class);
        }

            public function tags()
    {
        return $this->belongsToMany(Tag::class, 'tag_task');
    }


    public function user()
{
    return $this->belongsTo(User::class);
}


public function assignees()
{
    return $this->belongsToMany(User::class, 'task_user')  ->withPivot('status')
                ->withTimestamps();
}


    /**
     * Boot method to apply global scopes
     */
    protected static function booted()
    {
        // دائمًا eager load Tags و Notes
        static::addGlobalScope('withRelations', function (Builder $query) {
            $query->with(['tags', 'notes']);
        });
    }

 // In your Task model



    // Scope للبحث
    public function scopeSearch(Builder $query, ?string $term)
    {
        if (!$term) return $query;
        return $query->where('title', 'like', "%{$term}%")
                     ->orWhere('description', 'like', "%{$term}%");
    }

    // Scope للتصفية حسب is_completed
    public function scopeCompleted(Builder $query, $isCompleted)
    {
        if (is_null($isCompleted)) return $query;
        return $query->where('is_completed', $isCompleted);
    }

    // Scope لتصفية حسب Tags
    public function scopeWithTags(Builder $query, ?array $tags)
    {
        if (!$tags) return $query;
        return $query->whereHas('tags', fn($q) => $q->whereIn('tags.id', $tags));
    }

    // Scope للترتيب
    public function scopeSortByColumn(Builder $query, ?string $column, string $order = 'desc')
    {
        return $query->orderBy($column ?? 'created_at', $order);
    }
}

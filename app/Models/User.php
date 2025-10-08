<?php

namespace App\Models;

use App\Enums\UserRole;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;



use Tymon\JWTAuth\Contracts\JWTSubject;

class User extends Authenticatable implements JWTSubject , MustVerifyEmail
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];


    protected $casts = [
        'role' => UserRole::class,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }



     public function getJWTIdentifier()
    {
        return $this->getKey(); // بيرجع الـ id
    }

    /**
     * Return a key value array, containing any custom claims to be added to JWT.
     */
    public function getJWTCustomClaims()
    {
        return [];
    }



    public function roles()
{
    return $this->belongsToMany(Role::class);
}

public function hasRole($roleName)
{
    return $this->roles->contains('name', $roleName);
}

public function hasPermission($permissionName)
{
    foreach ($this->roles as $role) {
        if ($role->permissions->contains('name', $permissionName)) {
            return true;
        }
    }
    return false;
}


public function assignedTasks()
{
    return $this->belongsToMany(Task::class, 'task_user')->withPivot('status')
                ->withTimestamps();
}


 public function receivesBroadcastNotificationsOn()
    {
        return 'users.' . $this->id;
    }


//    public function notes()
//     {
//         return $this->hasMany(Note::class);
//     }
}

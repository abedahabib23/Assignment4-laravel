<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    /**
     * Create a new policy instance.
     */
    public function __construct()
    {

    }

   public function generatePdf(User $authUser, User $targetUser)
    {
        return $authUser->role === 'admin';
    }
}

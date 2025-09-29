<?php

namespace App\Http\Controllers;
/**
 * @OA\Info(title="Laravel Tasks Project", version="0.1")
 */
class Controller
{
    public function showNotifications()
{
    $user = auth()->user(); // فقط إذا كان مستخدم مسجل دخول session
    return view('notifications', compact('user'));
}

}

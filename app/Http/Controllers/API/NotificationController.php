<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Traits\ApiResponse;

/**
 * @OA\Tag(
 *     name="Notifications",
 *     description="API Endpoints for managing user notifications"
 * )
 */
class NotificationController extends Controller
{
    use ApiResponse;

    /**
     * @OA\Get(
     *     path="/api/notifications",
     *     summary="Get all notifications for the authenticated user",
     *     tags={"Notifications"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="All notifications retrieved successfully",
     *         @OA\JsonContent(
     *             type="array",
     *             @OA\Items(
     *                 @OA\Property(property="id", type="string", example="uuid-notification"),
     *                 @OA\Property(property="type", type="string", example="App\\Notifications\\NewTaskNotification"),
     *                 @OA\Property(property="data", type="object",
     *                     @OA\Property(property="title", type="string", example="New Task"),
     *                     @OA\Property(property="message", type="string", example="You have a new task assigned")
     *                 ),
     *                 @OA\Property(property="read_at", type="string", nullable=true, example=null),
     *                 @OA\Property(property="created_at", type="string", example="2025-10-08T10:00:00Z")
     *             )
     *         )
     *     )
     * )
     */
    public function index(Request $request)
    {
        return $this->successResponse(
            $request->user()->notifications,
            'All notifications retrieved successfully'
        );
    }

    /**
     * @OA\Get(
     *     path="/api/notifications/unread",
     *     summary="Get unread notifications for the authenticated user",
     *     tags={"Notifications"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="Unread notifications retrieved successfully",
     *         @OA\JsonContent(
     *             type="array",
     *             @OA\Items(
     *                 @OA\Property(property="id", type="string", example="uuid-notification"),
     *                 @OA\Property(property="type", type="string", example="App\\Notifications\\NewTaskNotification"),
     *                 @OA\Property(property="data", type="object",
     *                     @OA\Property(property="title", type="string", example="New Task"),
     *                     @OA\Property(property="message", type="string", example="You have a new task assigned")
     *                 ),
     *                 @OA\Property(property="read_at", type="string", nullable=true, example=null),
     *                 @OA\Property(property="created_at", type="string", example="2025-10-08T10:00:00Z")
     *             )
     *         )
     *     )
     * )
     */
    public function unread(Request $request)
    {
        return $this->successResponse(
            $request->user()->unreadNotifications,
            'Unread notifications retrieved successfully'
        );
    }

    /**
     * @OA\Put(
     *     path="/api/notifications/{id}/mark-as-read",
     *     summary="Mark a notification as read",
     *     tags={"Notifications"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Notification ID",
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Notification marked as read successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Notification marked as read")
     *         )
     *     )
     * )
     */
    public function markAsRead(Request $request, $id)
    {
        $notification = $request->user()->notifications()->findOrFail($id);
        $notification->markAsRead();

        return $this->successResponse(null, 'Notification marked as read');
    }

    /**
     * @OA\Delete(
     *     path="/api/notifications/{id}",
     *     summary="Delete a notification",
     *     tags={"Notifications"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Notification ID",
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Notification deleted successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Notification deleted successfully")
     *         )
     *     )
     * )
     */
    public function destroy(Request $request, $id)
    {
        $notification = $request->user()->notifications()->findOrFail($id);
        $notification->delete();

        return $this->successResponse(null, 'Notification deleted successfully');
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Traits\ApiResponse; // استدعاء الترايت

class NotificationController extends Controller
{
    use ApiResponse; // تفعيل الترايت

    /**
     * رجع كل التنبيهات
     */
    public function index(Request $request)
    {
        return $this->successResponse(
            $request->user()->notifications,
            'All notifications retrieved successfully'
        );
    }

    /**
     * رجع التنبيهات الغير مقروءة
     */
    public function unread(Request $request)
    {
        return $this->successResponse(
            $request->user()->unreadNotifications,
            'Unread notifications retrieved successfully'
        );
    }

    /**
     * تعليم Notification كمقروء
     */
    public function markAsRead(Request $request, $id)
    {
        $notification = $request->user()->notifications()->findOrFail($id);
        $notification->markAsRead();

        return $this->successResponse(null, 'Notification marked as read');
    }

    /**
     * حذف Notification
     */
    public function destroy(Request $request, $id)
    {
        $notification = $request->user()->notifications()->findOrFail($id);
        $notification->delete();

        return $this->successResponse(null, 'Notification deleted successfully');
    }
}

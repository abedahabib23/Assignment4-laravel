<?php

namespace App\Http\Controllers\API\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Gate;

class UserPdfController extends Controller
{
 public function generate(User $user)
{
    // تحقق مباشر من صلاحية Admin

$authUser = auth()->user(); // المستخدم الحالي

// مقارنة بالـ Enum مباشرة
if ($authUser->role !== UserRole::Admin) {
    return response()->json([
        'message' => 'Unauthorized'
    ], 403);
}

// أو مقارنة بالقيمة
if ($authUser->role->value !== UserRole::Admin->value) {
    return response()->json([
        'message' => 'Unauthorized'
    ], 403);
}

    // جلب بيانات المستخدم مع الملاحظات
    // $userData = $user->load('notes');
     $userData = $user; // بدون notes إذا ما في relation

    $pdf = Pdf::loadView('pdf.user', compact('userData'));

    // تأكد من وجود المجلد
    $pdfPath = storage_path('app/public/pdf');
    if (!File::exists($pdfPath)) {
        File::makeDirectory($pdfPath, 0755, true);
    }

    $fileName = "user_{$user->id}.pdf";
    $pdf->save($pdfPath . '/' . $fileName);

    return response()->json([
        'message' => 'PDF generated successfully',
        'url' => asset("storage/pdf/{$fileName}")
    ]);
}

///TODO: add download function
//TODO: add delete function

}

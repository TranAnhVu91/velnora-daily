<?php

namespace App\Http\Controllers\Api\V1\Admin\Concerns;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/** Ghi audit log thao tác quản trị (không ghi mật khẩu/token/secret). */
trait AuditsAdminActions
{
    protected function audit(Request $request, string $action, Model $subject, ?array $old, ?array $new): void
    {
        ActivityLog::create([
            'user_id' => $request->user()?->id,
            'action' => $action,
            'subject_type' => $subject::class,
            'subject_id' => $subject->getKey(),
            'old_values' => $old,
            'new_values' => $new,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent() ? mb_substr($request->userAgent(), 0, 512) : null,
        ]);
    }
}

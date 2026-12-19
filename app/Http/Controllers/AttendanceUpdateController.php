<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Admin\AdminAttendanceController;


class AttendanceUpdateController extends Controller
{
    public function update($id)
    {
        if (auth()->user()->admin_status) {
            return app()->call(
                [app(AdminAttendanceController::class), 'update'],
                ['id' => $id]
            );
        }

        return app()->call(
            [app(AttendanceController::class), 'update'],
            ['id' => $id]
        );
    }
}
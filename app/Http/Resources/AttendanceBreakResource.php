<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * 勤怠の休憩情報をAPIレスポンスに変換するResource
 */
class AttendanceBreakResource extends JsonResource
{
    /**
     * 休憩情報を配列に変換する
     * @param Request $request リクエスト情報 
     * @return array<string, mixed> 変換した休憩情報
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'attendance_record_id' => $this->attendance_record_id,
            'break_start' => $this->break_start,
            'break_end' => $this->break_end,
        ];
    }
}

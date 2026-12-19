<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * 勤怠修正申請情報をAPIレスポンスに変換するResource
 */
class ApplicationResource extends JsonResource
{
    /**
     * 修正申請情報を配列に変換する
     *
     * @param Request $request リクエスト情報
     * @return array<string, mixed> 変換した修正申請情報
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'attendance_record_id' => $this->attendance_record_id,
            'clock_in' => $this->clock_in,
            'clock_out' => $this->clock_out,
            'comment' => $this->comment,
            'status' => $this->status,
            'approved_by' => $this->approved_by,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'breaks' => AttendanceBreakResource::collection(
                $this->whereLoaded('breaks')),
        ];
    }
}

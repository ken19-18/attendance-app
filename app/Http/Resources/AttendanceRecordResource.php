<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * 勤怠レコード情報をAPIレスポンスに変換するResource
 */
class AttendanceRecordResource extends JsonResource
{
    /**
     * 勤怠レコード情報を配列に変換する
     *
     * @param Request $request リクエスト情報 
     * @return array<string, mixed> 変換した勤怠レコード情報
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'user_name' => $this->whenLoaded(
                'user',
                fn () => $this->user->name
            ),
            'user' => new UserResource($this->whenLoaded('user')),
            'date' => $this->date,
            'clock_in' => $this->clock_in,
            'clock_out' => $this->clock_out,
            'total_time' => $this->total_time,
            'total_break_time' => $this->total_break_time,
            'comment' => $this->admin_comment,
            'breaks' => AttendanceBreakResource::collection(
                $this->whenLoaded('breaks')),
            'applications' => ApplicationResource::collection(
                $this->whenLoaded('attendanceCorrectRequests')),
        ];
    }
}

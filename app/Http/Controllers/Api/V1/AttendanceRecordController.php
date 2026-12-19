<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\IndexAttendanceRecordRequest;
use App\Http\Requests\Api\V1\StoreAttendanceRecordRequest;
use App\Http\Requests\Api\V1\UpdateAttendanceRecordRequest;
use App\Http\Resources\AttendanceRecordResource;
use App\Models\AttendanceRecord;
use App\Services\AttendanceCalculationService;
use Illuminate\Http\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Pagination\LengthAwarePaginator;
/**
 * 勤怠レコードに関するAPI処理を担当するコントローラー
 */

class AttendanceRecordController extends Controller
{
    /**
     * 勤怠レコード一覧を取得する
     * 
     * @param IndexAttendanceRecordRequest $request 勤怠一覧取得リクエスト
     * @param AttendanceCalculationService $calculationService 勤怠時間計算Service
     * @return JsonResponse 勤怠レコード一覧
     */

    public function index(
        IndexAttendanceRecordRequest $request,
        AttendanceCalculationService $calculationService
    ): JsonResponse {
        $validated = $request->validated();
        
        /** @var LengthAwarePaginator $attendanceRecords */
        $attendanceRecords = AttendanceRecord::with(['user', 'breaks', 'attendanceCorrectRequests',])
            ->when(
                $validated['user_id'] ?? null,
                fn($query, $userId) => $query->where('user_id', $userId)
            )
            ->when(
                $validated['date'] ?? null,
                fn($query, $date) => $query->whereDate('date', $date)
            )
            ->when(
                $validated['month'] ?? null,
                fn($query, $month) => $query->where('date', 'like', $month . '%')
            )
            ->latest('date')
            ->paginate(
                $validated['per_page'] ?? 20,
                ['*'],
                'page',
                $validated['page'] ?? 1
            );

        $attendanceRecords->getCollection()->each(
            function ($attendanceRecord) use ($calculationService): void {
                $breakSeconds = $calculationService
                    ->calculateBreakSeconds($attendanceRecord);

                $workSeconds = $calculationService
                    ->calculateWorkSeconds($attendanceRecord);

                $attendanceRecord->setAttribute(
                    'total_break_time',
                    $calculationService->formatDuration($breakSeconds)
                );

                $attendanceRecord->setAttribute(
                    'total_time',
                    $workSeconds !== null
                    ? $calculationService->formatDuration($workSeconds)
                    : null
                );
            }
        );

        return AttendanceRecordResource::collection($attendanceRecords)
            ->response();
    }

    /**
     * 指定された勤怠レコードの詳細を取得する
     * 
     * @param AttendanceRecord $attendanceRecord 対象の勤怠レコード
     * @return AttendanceRecordResource 勤怠レコードの詳細
     */

    public function show(AttendanceRecord $attendanceRecord): AttendanceRecordResource
    {
        $attendanceRecord->load([
            'user',
            'breaks',
            'attendanceCorrectRequests',
        ]);

        return new AttendanceRecordResource($attendanceRecord);
    }


    /**
     * 勤怠レコードを新規登録する
     * 
     * @param StoreAttendanceRecordRequest $request 勤怠登録リクエスト
     * @return JsonResponse 登録した勤怠レコード
     */

    public function store(StoreAttendanceRecordRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $attendanceRecord = $request->user()
            ->attendanceRecords()
            ->create($validated);

        $attendanceRecord->load(['user', 'breaks']);

        return (new AttendanceRecordResource($attendanceRecord))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * 勤怠レコードを更新する
     * 
     * @param UpdateAttendanceRecordRequest $request 勤怠更新リクエスト
     * @param AttendanceRecord $attendanceRecord 更新対象の勤怠レコード
     * @return AttendanceRecordResource 更新した勤怠レコード
     */

    public function update(
        UpdateAttendanceRecordRequest $request,
        AttendanceRecord $attendanceRecord
    ): AttendanceRecordResource {
        $this->authorize('update', $attendanceRecord);

        $attendanceRecord->update($request->validated());

        $attendanceRecord->load([
            'user',
            'breaks',
            'attendanceCorrectRequests',
        ]);

        return new AttendanceRecordResource($attendanceRecord);
    }

    /**
     * 勤怠レコードを削除する
     * 
     * @param AttendanceRecord $attendanceRecord 削除対象の勤怠レコード
     * @return Response 削除結果
     */

    public function destroy(AttendanceRecord $attendanceRecord): Response
    {
        $this->authorize('delete', $attendanceRecord);

        $attendanceRecord->delete();

        return response()->noContent();
    }
}

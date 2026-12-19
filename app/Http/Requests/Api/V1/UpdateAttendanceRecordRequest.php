<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * 勤怠更新APIのリクエストを検証する
 */
class UpdateAttendanceRecordRequest extends FormRequest
{
    /**
     * リクエストの実行を許可する
     * 
     * @return bool
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * バリデーションルールを定義する
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'date' => [
                'sometimes',
                'required',
                'date_format:Y-m-d',
                Rule::unique('attendance_records', 'date')
                    ->where('user_id', $this->user()->id)
                    ->ignore($this->route('attendanceRecord')),
            ],
            'clock_in' => [
                'sometimes',
                'required',
                'date_format:H:i:s',
            ],
            'clock_out' => [
                'sometimes',
                'nullable',
                'date_format:H:i:s',
            ],
            'comment' => [
                'sometimes',
                'nullable',
                'string',
                'max:255',
            ],
        ];
    }

    /**
     * バリデーションエラーメッセージを定義する
     * 
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'date.required' => '勤怠日は必須です。',
            'date.date_format' => '勤怠日は YYYY-MM-DD 形式で指定してください。',
            'date.unique' => 'この日付の勤怠は既に登録されています。',
            'clock_in.required' => '出勤時刻は必須です。',
            'clock_in.date_format' => '出勤時刻は HH:MM:SS 形式で指定してください。',
            'clock_out.date_format' => '退勤時刻は HH:MM:SS 形式で指定してください。',
            'clock_out.after' => '退勤時刻は出勤時刻より後の時刻を指定してください。',
            'comment.max' => '備考は 255 文字以内で入力してください。',
        ];
    }

    /**
     * バリデーション後に時刻の整合性を確認する
     * 
     * @param \Illuminate\Validation\Validator $validator バリデーター
     * @return void
     */

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $clockIn = $this->input(
                'clock_in',
                $this->route('attendanceRecord')->clock_in
            );

            $clockOut = $this->input(
                'clock_out',
                $this->route('attendanceRecord')->clock_out
            );

            if (
                $clockIn !== null &&
                $clockOut !== null &&
                $clockOut <= $clockIn
            ) {
                $validator->errors()->add(
                    'clock_out',
                    '退勤時刻は出勤時刻より後の時刻を指定してください。'
                );
            }
        });
    }
}

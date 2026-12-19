<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;
use App\Models\AttendanceCorrectRequest;

class AttendanceCorrectionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'new_clock_in' => ['required', 'date_format:H:i'],
            'new_clock_out' => ['required', 'date_format:H:i'],

            'new_break_in' => ['array'],
            'new_break_out' => ['array'],

            'new_break_in.*' => ['nullable', 'date_format:H:i'],
            'new_break_out.*' => ['nullable', 'date_format:H:i', 'required_with:new_break_in.*'],

            'comment' => ['required', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'comment.required' => '備考を記入してください',
        ];
    }
    protected function withValidator(Validator $validator): void
    {
        $validator->after(function ($validator) {
            $clockIn = $this->input('new_clock_in');
            $clockOut = $this->input('new_clock_out');

            if (
                !$validator->errors()->has('new_clock_in') &&
                !$validator->errors()->has('new_clock_out') &&
                $clockIn > $clockOut
            ) {
                $validator->errors()->add(
                    'new_clock_in',
                    '出勤時間もしくは退勤時間が不適切な値です'
                );
            }

            $breakIns = $this->input('new_break_in', []);
            $breakOuts = $this->input('new_break_out', []);

            foreach ($breakIns as $index => $breakIn) {
                $breakOut = $breakOuts[$index] ?? null;

                if (
                    $breakIn !== null &&
                    !$validator->errors()->has('new_break_in.' . $index) &&
                    !$validator->errors()->has('new_clock_in') &&
                    !$validator->errors()->has('new_clock_out') &&
                    ($breakIn < $clockIn || $breakIn > $clockOut)
                ) {
                    $validator->errors()->add(
                        'new_break_in.' . $index,
                        '休憩時間が不適切な値です'
                    );
                }

                if (
                    ($breakIn === null && $breakOut !== null) ||
                    ($breakIn !== null && $breakOut === null)
                ) {
                    $validator->errors()->add(
                        'new_break_in.' . $index,
                        '休憩時間が不適切な値です'
                    );
                }

                if (
                    $breakOut !== null &&
                    !$validator->errors()->has('new_break_out.' . $index) &&
                    !$validator->errors()->has('new_clock_out') &&
                    $breakOut > $clockOut
                ) {
                    $validator->errors()->add(
                        'new_break_out.' . $index,
                        '休憩時間もしくは退勤時間が不適切な値です'
                    );
                }
            }
        });
    }
}

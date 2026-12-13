<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class AttendanceCorrectionRequest extends FormRequest
{
    /**
     * このリクエストを許可する
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * 入力値の基本的なバリデーションルール
     */
    public function rules(): array
    {
        return [
            'new_clock_in' => ['required', 'date_format:H:i'],
            'new_clock_out' => ['required', 'date_format:H:i'],

            'new_break_in' => ['nullable', 'array'],
            'new_break_in.*' => ['nullable', 'date_format:H:i'],

            'new_break_out' => ['nullable', 'array'],
            'new_break_out.*' => ['nullable', 'date_format:H:i'],

            'comment' => ['required', 'string'],
        ];
    }

    /**
     * バリデーション後に時刻の前後関係を確認する
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function ($validator) {
            $clockIn = $this->input('new_clock_in');
            $clockOut = $this->input('new_clock_out');

            // 出勤時刻と退勤時刻の前後関係を確認
            if (
                $clockIn &&
                $clockOut &&
                !$validator->errors()->has('new_clock_in') &&
                !$validator->errors()->has('new_clock_out') &&
                $clockIn > $clockOut
            ) {
                $validator->errors()->add(
                    'new_clock_in',
                    '出勤時間もしくは退勤時間が不適切な値です'
                );
            }

            // 休憩開始・終了時刻を取得
            $breakStarts = $this->input('new_break_in', []);
            $breakEnds = $this->input('new_break_out', []);

            if (!is_array($breakStarts)) {
                $breakStarts = [];
            }

            if (!is_array($breakEnds)) {
                $breakEnds = [];
            }

            // 休憩時間の前後関係を確認
            foreach ($breakStarts as $index => $breakStart) {
                if (
                    !$breakStart ||
                    !$clockIn ||
                    !$clockOut ||
                    $validator->errors()->has("new_break_in.$index") ||
                    $validator->errors()->has('new_clock_in') ||
                    $validator->errors()->has('new_clock_out')
                ) {
                    continue;
                }

                if ($breakStart < $clockIn || $breakStart > $clockOut) {
                    $validator->errors()->add(
                        "new_break_in.$index",
                        '休憩時間が不適切な値です'
                    );
                }
            }

            foreach ($breakEnds as $index => $breakEnd) {
                if (
                    !$breakEnd ||
                    !$clockOut ||
                    $validator->errors()->has("new_break_out.$index") ||
                    $validator->errors()->has('new_clock_out')
                ) {
                    continue;
                }

                if ($breakEnd > $clockOut) {
                    $validator->errors()->add(
                        "new_break_out.$index",
                        '休憩時間もしくは退勤時間が不適切な値です'
                    );
                }
            }
        });
    }

    /**
     * バリデーションエラーメッセージ
     */
    public function messages(): array
    {
        return [
            'comment.required' => '備考を記入してください',
        ];
    }
}

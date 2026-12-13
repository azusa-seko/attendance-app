<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ApplicationResource extends JsonResource
{
    /**
     * 申請情報をAPIレスポンスに変換する
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'attendance_record_id' => $this->attendance_record_id,
            'user_id' => $this->user_id,
            'new_date' => $this->new_date?->format('Y-m-d'),
            'new_clock_in' => $this->new_clock_in,
            'new_clock_out' => $this->new_clock_out,
            'comment' => $this->comment,
            'approval_status' => $this->getRawOriginal('approval_status'),
            'application_date' => $this->application_date,
            'breaks' => AttendanceCorrectionRequestBreakResource::collection(
                $this->whenLoaded('breaks')
            ),
        ];
    }
}
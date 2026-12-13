<?php

namespace App\Http\Resources;

use App\Http\Resources\Api\V1\ApplicationResource;
use App\Http\Resources\Api\V1\AttendanceBreakResource;
use App\Http\Resources\Api\V1\UserResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AttendanceRecordResource extends JsonResource
{
    /**
     * 勤怠情報をAPIレスポンスに変換する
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
            'total_time' => $this->formatDuration($this->total_time),
            'total_break_time' => $this->formatDuration(
                $this->total_break_time
            ),
            'comment' => $this->comment,
            'breaks' => AttendanceBreakResource::collection(
                $this->whenLoaded('breaks')
            ),
            'applications' => ApplicationResource::collection(
                $this->whenLoaded('correctionRequests')
            ),
        ];
    }

    /**
     * 秒数を時分形式に変換する
     */
    private function formatDuration(?int $seconds): string
    {
        $seconds = $seconds ?? 0;

        $hours = intdiv($seconds, 3600);
        $minutes = intdiv($seconds % 3600, 60);

        return sprintf('%02d:%02d', $hours, $minutes);
    }
}
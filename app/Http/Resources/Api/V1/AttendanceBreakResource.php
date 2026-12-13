<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AttendanceBreakResource extends JsonResource
{
    /**
     * 休憩情報をAPIレスポンスに変換する
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'break_start' => $this->break_start,
            'break_end' => $this->break_end,
        ];
    }
}
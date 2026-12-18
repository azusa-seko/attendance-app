<?php

namespace Database\Seeders;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;

class DatabaseSeeder extends Seeder
{
    /**
     * テスト用ユーザーと勤怠データを登録する
     */
    public function run(): void
    {
        $users = [
            [
                'name' => 'ユーザー1',
                'email' => 'user1@example.com',
                'password' => 'password',
                'is_admin' => false,
            ],
            [
                'name' => 'ユーザー2',
                'email' => 'user2@example.com',
                'password' => 'password',
                'is_admin' => false,
            ],
            [
                'name' => '管理者',
                'email' => 'user3@example.com',
                'password' => 'password',
                'is_admin' => true,
            ],
        ];

        foreach ($users as $index => $userData) {
            $user = User::updateOrCreate(
                ['email' => $userData['email']],
                [
                    'name' => $userData['name'],
                    'password' => $userData['password'],
                    'is_admin' => $userData['is_admin'],
                    'email_verified_at' => now(),
                ]
            );

            $this->seedUserAttendance($user, $index === 0);
        }
    }

    /**
     * ユーザーの勤怠データを登録する
     */
    private function seedUserAttendance(User $user, bool $isTargetUser): void
    {
        $previousDates = $this->previousMonthDates();

        foreach ($previousDates as $date) {
            $this->createAttendance($user, $date, '09:00:00', '18:00:00');
        }

        $currentDates = $this->currentMonthDates();
        $patterns = $isTargetUser
            ? $this->targetUserPatterns()
            : array_fill(0, 17, ['09:00:00', '18:00:00']);

        foreach ($currentDates as $index => $date) {
            [$clockIn, $clockOut] = $patterns[$index];

            $this->createAttendance($user, $date, $clockIn, $clockOut);
        }
    }

    /**
     * 勤怠と休憩データを登録する
     */
    private function createAttendance(
        User $user,
        Carbon $date,
        string $clockIn,
        string $clockOut
    ): void {
        $record = $user->attendanceRecords()->updateOrCreate(
            ['date' => $date->toDateString()],
            [
                'clock_in' => $clockIn,
                'clock_out' => $clockOut,
                'comment' => null,
            ]
        );

        $record->breaks()->delete();

        $record->breaks()->create([
            'break_start' => '12:00:00',
            'break_end' => '13:00:00',
        ]);

        $record->recalculateTotalTimes();
    }

    /**
     * 過去5か月分の勤怠日を取得する
     */
    private function previousMonthDates(): Collection
    {
        return collect(range(0, 4))
            ->flatMap(function (int $month): Collection {
                $startDate = Carbon::now()
                    ->startOfMonth()
                    ->subMonths(5 - $month);

                return collect(range(0, $startDate->daysInMonth - 1))
                    ->map(fn (int $day): Carbon => $startDate->copy()->addDays($day))
                    ->filter(fn (Carbon $date): bool => $date->isWeekday())
                    ->take(15);
            })
            ->values();
    }

    /**
     * 当月の勤怠日を取得する
     */
    private function currentMonthDates(): Collection
    {
        $startDate = Carbon::now()->startOfMonth();

        return collect(range(0, 16))
            ->map(fn (int $day): Carbon => $startDate->copy()->addDays($day));
    }

    /**
     * ユーザー1の当月の勤怠パターンを取得する
     */
    private function targetUserPatterns(): array
    {
        return [
            ...array_fill(0, 10, ['09:00:00', '18:00:00']),
            ...array_fill(0, 3, ['09:00:00', '20:00:00']),
            ...array_fill(0, 2, ['09:30:00', '18:00:00']),
            ['09:00:00', '17:00:00'],
            ['08:00:00', '21:00:00'],
        ];
    }
}

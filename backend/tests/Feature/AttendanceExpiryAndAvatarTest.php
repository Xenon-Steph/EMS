<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AttendanceExpiryAndAvatarTest extends TestCase
{
    use RefreshDatabase;

    // Vraie image PNG de 1 pixel : le test n'a pas besoin de l'extension GD.
    private const PNG_1PX = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

    private function employee(): User
    {
        return User::create(['name' => 'Test Pointage', 'email' => uniqid('pointage').'@example.test', 'password' => Str::random(24), 'role' => 'employee', 'salary' => 0, 'is_active' => true]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_clock_out_within_24_hours_still_works(): void
    {
        Sanctum::actingAs($this->employee());
        Carbon::setTestNow('2026-12-01 08:00:00');
        $this->postJson('/api/attendance/clock-in')->assertCreated();
        Carbon::setTestNow('2026-12-02 07:59:00');
        $this->postJson('/api/attendance/clock-out')->assertOk();
    }

    public function test_arrival_older_than_24_hours_is_cancelled_and_day_counts_as_absence(): void
    {
        $worker = $this->employee();
        Sanctum::actingAs($worker);
        Carbon::setTestNow('2026-12-01 08:00:00');
        $this->postJson('/api/attendance/clock-in')->assertCreated();

        Carbon::setTestNow('2026-12-02 08:00:01');
        $this->postJson('/api/attendance/clock-out')->assertUnprocessable()->assertJsonFragment(['message' => 'Votre arrivée date de plus de 24 h sans pointage de départ : elle a été annulée et la journée est comptée comme absence. Vous pouvez pointer une nouvelle arrivée.']);

        $this->assertDatabaseMissing('attendances', ['user_id' => $worker->id, 'work_date' => '2026-12-01']);
        $this->assertDatabaseHas('activity_logs', ['user_id' => $worker->id, 'action' => 'attendance.expired']);
        $this->getJson('/api/attendance/today')->assertOk()->assertContent('');
        $this->postJson('/api/attendance/clock-in')->assertCreated()->assertJsonPath('work_date', '2026-12-02');
    }

    public function test_stale_arrival_is_also_cleared_when_the_employee_opens_the_page(): void
    {
        $worker = $this->employee();
        Sanctum::actingAs($worker);
        Carbon::setTestNow('2026-12-01 09:00:00');
        $this->postJson('/api/attendance/clock-in')->assertCreated();
        Carbon::setTestNow('2026-12-03 09:00:00');
        $this->getJson('/api/attendance/today')->assertOk()->assertContent('');
        $this->assertSame(0, Attendance::where('user_id', $worker->id)->count());
    }

    public function test_profile_photo_is_stored_and_its_url_returned(): void
    {
        Storage::fake('public');
        $user = $this->employee();
        Sanctum::actingAs($user);

        $res = $this->post('/api/profile/avatar', ['avatar' => UploadedFile::fake()->createWithContent('moi.png', base64_decode(self::PNG_1PX))], ['Accept' => 'application/json'])->assertOk();

        $path = $user->fresh()->avatar_path;
        $this->assertStringStartsWith('avatars/', $path);
        Storage::disk('public')->assertExists($path);
        $this->assertNotNull($res->json('avatar_url'));
    }

    public function test_a_broken_avatar_path_gives_no_url(): void
    {
        $user = $this->employee();
        $user->forceFill(['avatar_path' => '0'])->save();
        $this->assertNull($user->fresh()->avatar_url);
    }
}

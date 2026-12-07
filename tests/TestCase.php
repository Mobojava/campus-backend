<?php

namespace Tests;

use App\Enums\NotificationChannel;
use App\Models\NotificationPreference;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function enableNotificationsFor(User ...$users): void
    {
        foreach ($users as $user) {
            foreach (NotificationChannel::cases() as $channel) {
                NotificationPreference::query()->updateOrCreate(
                    ['user_id' => $user->id, 'channel' => $channel->value],
                    ['enabled' => true],
                );
            }
        }
    }
}

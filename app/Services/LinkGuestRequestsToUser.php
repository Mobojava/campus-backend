<?php

namespace App\Services;

use App\Models\GuestRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class LinkGuestRequestsToUser
{
    public function handle(User $user): void
    {
        DB::transaction(function () use ($user): void {
            GuestRequest::query()
                ->whereNull('host_user_id')
                ->where('host_student_number', $user->student_number)
                ->update(['host_user_id' => $user->id]);

            GuestRequest::query()
                ->whereNull('guest_user_id')
                ->where('guest_national_id', $user->national_id)
                ->update(['guest_user_id' => $user->id]);
        });
    }
}

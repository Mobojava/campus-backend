<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\TeamMemberResource;
use App\Models\TeamMember;
use App\Services\TeamService;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\Request;

#[Group('مسابقات', weight: 6)]
class TeamInvitationController extends Controller
{
    /** پذیرش دعوت عضویت در تیم. */
    public function accept(Request $request, TeamMember $member, TeamService $service): TeamMemberResource
    {
        abort_unless($member->user_id === $request->user()->id, 404);

        return new TeamMemberResource($service->acceptInvitation($member, $request->user()));
    }

    /** رد دعوت عضویت در تیم. */
    public function decline(Request $request, TeamMember $member, TeamService $service): TeamMemberResource
    {
        abort_unless($member->user_id === $request->user()->id, 404);

        return new TeamMemberResource($service->declineInvitation($member, $request->user()));
    }
}

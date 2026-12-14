<?php

namespace App\Http\Controllers\Web;

use App\Models\Event;
use App\Models\EventInvitation;
use App\Services\QrCodeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminEventInvitationController
{
    public function index(Event $event)
    {
        $invitations = EventInvitation::where('event_id', $event->id)->with('registration')->latest('id')->paginate(50);

        return response()->view('admin.events.invitations', compact('event', 'invitations'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $request, Event $event)
    {
        $data = $request->validate(['count' => ['required', 'integer', 'min:1', 'max:50']]);
        $created = DB::transaction(function () use ($event, $data) {
            $created = [];
            for ($i = 0; $i < (int) $data['count']; $i++) {
                $token = bin2hex(random_bytes(32));
                $invitation = EventInvitation::create(['event_id' => $event->id, 'token_hash' => hash('sha256', $token)]);
                $created[] = ['id' => $invitation->id, 'token' => $token];
            }
            return $created;
        });

        $request->session()->put('generated_invitations.'.$event->id, $created);
        return redirect()->route('admin.events.invitations.generated', $event);
    }

    public function generated(Request $request, Event $event)
    {
        $sessionKey = 'generated_invitations.'.$event->id;
        $created = $request->session()->get($sessionKey, []);
        if (! is_array($created) || ! $created) return redirect()->route('admin.events.invitations.index', $event);

        $invitations = collect($created)->map(function ($entry) use ($event) {
            $url = route('events.register', ['event' => $event->slug, 'invite' => $entry['token']]);
            return ['id' => $entry['id'], 'url' => $url, 'qr' => QrCodeService::generateDataUri($url, 240)];
        });

        $html = view('admin.events.invitations-generated', compact('event', 'invitations'))->render();
        $request->session()->forget($sessionKey);

        return response($html)
            ->header('Cache-Control', 'private, no-store')
            ->header('Referrer-Policy', 'no-referrer');
    }

    public function revoke(Event $event, EventInvitation $invitation)
    {
        abort_unless($invitation->event_id === $event->id, 404);
        DB::transaction(function () use ($invitation) {
            $invitation = EventInvitation::whereKey($invitation->id)->lockForUpdate()->firstOrFail();
            abort_if($invitation->used_at || $invitation->revoked_at, 422, __('This invitation has already been used or revoked.'));
            $invitation->update(['revoked_at' => now()]);
        });
        return back()->with('success', __('Invitation revoked.'));
    }
}

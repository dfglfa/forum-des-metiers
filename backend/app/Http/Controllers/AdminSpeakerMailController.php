<?php

namespace App\Http\Controllers;

use App\Mail\SpeakerBroadcast;
use App\Models\AppSetting;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

class AdminSpeakerMailController extends Controller
{
    private const MESSAGES_PER_CONNECTION = 5;

    private const RECIPIENTS_ALL = 'all';
    private const RECIPIENTS_INCOMPLETE = 'incomplete';

    public function recipientCount(Request $request): JsonResponse
    {
        $validated = $request->validate($this->recipientRules());

        return response()->json(['count' => $this->speakers($validated['recipients'] ?? null)->count()]);
    }

    public function send(Request $request, AdminInviteController $names): JsonResponse
    {
        $validated = $request->validate($this->recipientRules() + [
            'subject_de' => ['required', 'string', 'max:200'],
            'subject_fr' => ['required', 'string', 'max:200'],
            'body_de'    => ['required', 'string', 'max:5000'],
            'body_fr'    => ['required', 'string', 'max:5000'],
        ]);

        $replyTo = AppSetting::get('event_manager_email', 'admin@example.com');
        $count = 0;

        $this->speakers($validated['recipients'] ?? null)
            ->each(function (User $user) use ($validated, $names, $replyTo, &$count) {
                $profile = $user->consultantProfile;
                $language = $profile?->language === 'fr' ? 'fr' : 'de';

                $name = $profile && $profile->salutation && $profile->last_name
                    ? $names->nameForPlaceholder($profile->salutation, $profile->last_name, $language)
                    : $user->name;

                $body = str_replace('$NAME', $name, $validated['body_' . $language]);

                Mail::to($user->email)->send(
                    new SpeakerBroadcast($validated['subject_' . $language], $body, $language, $replyTo)
                );
                $count++;

                // SMTP servers cap messages per session (error 452) - reconnect regularly.
                if ($count % self::MESSAGES_PER_CONNECTION === 0) {
                    Mail::mailer()->getSymfonyTransport()->stop();
                }
            });

        return response()->json(['sent_count' => $count]);
    }

    private function recipientRules(): array
    {
        return ['recipients' => ['sometimes', Rule::in([self::RECIPIENTS_ALL, self::RECIPIENTS_INCOMPLETE])]];
    }

    /** @return Collection<int, User> */
    private function speakers(?string $recipients): Collection
    {
        $speakers = User::where('role', User::ROLE_CONSULTANT)
            ->whereNotNull('email')
            ->with('consultantProfile')
            ->get();

        return $recipients === self::RECIPIENTS_INCOMPLETE
            ? $speakers->filter(fn (User $user) => $this->isIncomplete($user))->values()
            : $speakers;
    }

    /**
     * Takes part in the forum but has told us nothing about their career, so no topic can be
     * derived for them.
     */
    private function isIncomplete(User $user): bool
    {
        $profile = $user->consultantProfile;

        return $user->is_participating
            && blank($profile?->career_path)
            && blank($profile?->current_situation)
            && blank($profile?->why_this_career);
    }
}

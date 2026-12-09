<?php

namespace App\Http\Controllers;

use App\Models\PushSubscription;
use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Minishlink\WebPush\WebPush;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\VAPID;
use Illuminate\Support\Facades\Storage;

class PushNotificationController extends Controller
{
    public function subscribe(Request $request): JsonResponse
    {
        $request->validate([
            'endpoint'   => 'required|string',
            'keys.p256dh' => 'required|string',
            'keys.auth'   => 'required|string',
        ]);

        PushSubscription::updateOrCreate(
            ['endpoint'   => $request->endpoint],
            [
                'public_key'  => $request->input('keys.p256dh'),
                'auth_token'  => $request->input('keys.auth'),
            ]
        );

        return response()->json(['message' => 'Subscription berhasil disimpan']);
    }

    public function vapidPublicKey(): JsonResponse
    {
        $public = env('VAPID_PUBLIC_KEY') ?: config('app.vapid_public_key');
        $private = env('VAPID_PRIVATE_KEY') ?: config('app.vapid_private_key');

        if (! $public || ! $private) {
            try {
                if (Storage::disk('local')->exists('vapid_keys.json')) {
                    $data = json_decode(Storage::disk('local')->get('vapid_keys.json'), true);
                    $public = $public ?? ($data['public'] ?? null);
                    $private = $private ?? ($data['private'] ?? null);
                }
            } catch (\Throwable $e) {
                // ignore
            }
        }
    
        if (! $public || ! $private) {
            try {
                $keys = VAPID::createVapidKeys();
                $public = $keys['publicKey'];
                $private = $keys['privateKey'];
                try {
                    Storage::disk('local')->put('vapid_keys.json', json_encode(['public' => $public, 'private' => $private]));
                } catch (\Throwable $e) {
                    \Log::warning('[TaskMI] Gagal menyimpan VAPID keys ke storage: ' . $e->getMessage());
                }
            } catch (\Throwable $e) {
                \Log::warning('[TaskMI] Gagal membuat VAPID keys: ' . $e->getMessage());
            }
        }

        return response()->json(['key' => $public]);
    }

    public function debugSubscribers(): JsonResponse
    {
        if (app()->environment('production')) {
            return response()->json(['message' => 'Not available in production'], 403);
        }

        $subs = PushSubscription::all();
        $count = $subs->count();
        $sample = $subs->take(5)->map(function ($s) {
            return [
                'id' => $s->id,
                'endpoint_masked' => substr($s->endpoint, 0, 30) . '...'
            ];
        });

        return response()->json(['count' => $count, 'sample' => $sample]);
    }

    public function unsubscribe(Request $request): JsonResponse
    {
        PushSubscription::where('endpoint', $request->endpoint)->delete();
        return response()->json(['message' => 'Unsubscribe berhasil']);
    }

    public function sendTest(Request $request): JsonResponse
    {
        $subscriptions = PushSubscription::all();

        if ($subscriptions->isEmpty()) {
            return response()->json(['message' => 'Tidak ada subscriber'], 404);
        }

        $urgentTask = Task::where('status', '!=', 'done')
            ->whereNotNull('deadline')
            ->whereDate('deadline', '>=', now())
            ->whereDate('deadline', '<=', now()->addDays(2))
            ->orderBy('deadline')
            ->first();

        $payload = $urgentTask
            ? [
                'title' => 'TaskMI — Deadline Mendekat!',
                'body'  => "\"{$urgentTask->title}\" ({$urgentTask->mata_kuliah_label}) — {$urgentTask->days_left} hari lagi",
                'icon'  => '/icons/icon-192.png',
                'url'   => '/',
              ]
            : [
                'title' => 'TaskMI — Test Notifikasi',
                'body'  => 'Push notification berhasil! Tidak ada deadline mendesak saat ini.',
                'icon'  => '/icons/icon-192.png',
                'url'   => '/',
              ];

        $this->sendToAll($subscriptions, $payload);

        return response()->json(['message' => 'Notifikasi berhasil dikirim', 'payload' => $payload]);
    }

    public function sendDeadlineReminders(): JsonResponse
    {
        $subscriptions = PushSubscription::all();
        if ($subscriptions->isEmpty()) {
            return response()->json(['message' => 'Tidak ada subscriber']);
        }

        $tomorrow = now()->addDay()->toDateString();
        $tasks = Task::where('status', '!=', 'done')
            ->whereDate('deadline', $tomorrow)
            ->get();

        if ($tasks->isEmpty()) {
            return response()->json(['message' => 'Tidak ada tugas deadline besok']);
        }

        foreach ($tasks as $task) {
            $payload = [
                'title' => '⏰ Deadline Besok!',
                'body'  => "\"{$task->title}\" ({$task->mata_kuliah_label}) — deadline besok!",
                'icon'  => '/icons/icon-192.png',
                'url'   => '/',
            ];
            $this->sendToAll($subscriptions, $payload);
        }

        return response()->json(['message' => "{$tasks->count()} reminder dikirim"]);
    }

    private function sendToAll($subscriptions, array $payload): void
    {
        $vapidPublic  = config('app.vapid_public_key');
        $vapidPrivate = config('app.vapid_private_key');

        if (!$vapidPublic || !$vapidPrivate) {
            \Log::warning('[TaskMI] VAPID keys belum dikonfigurasi di .env');
            return;
        }

        $auth = [
            'VAPID' => [
                'subject'    => 'mailto:admin@taskmi.id',
                'publicKey'  => $vapidPublic,
                'privateKey' => $vapidPrivate,
            ],
        ];

        $webPush = new WebPush($auth);

        foreach ($subscriptions as $sub) {
            $subscription = Subscription::create([
                'endpoint'        => $sub->endpoint,
                'keys'            => [
                    'p256dh' => $sub->public_key,
                    'auth'   => $sub->auth_token,
                ],
            ]);
            $webPush->queueNotification($subscription, json_encode($payload));
        }

        foreach ($webPush->flush() as $report) {
            if ($report->isSubscriptionExpired()) {
                PushSubscription::where('endpoint', $report->getEndpoint())->delete();
            }
        }
    }
}
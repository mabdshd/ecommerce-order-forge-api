<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Operations;

use App\Http\Controllers\Controller;
use App\Jobs\PublishOutboxMessage;
use App\Models\OutboxMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class OutboxController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()?->tokenCan('operations'), 403);

        $messages = OutboxMessage::query()->latest('id')->paginate(50);

        return response()->json(['data' => $messages]);
    }

    public function retry(Request $request, OutboxMessage $message): JsonResponse
    {
        abort_unless($request->user()?->tokenCan('operations'), 403);

        if ($message->published_at !== null) {
            return response()->json(['data' => ['queued' => false, 'reason' => 'already_published']]);
        }

        PublishOutboxMessage::dispatch((int) $message->getKey());

        return response()->json(['data' => ['queued' => true]], 202);
    }
}

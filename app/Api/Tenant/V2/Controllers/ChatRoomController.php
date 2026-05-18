<?php

namespace App\Api\Tenant\V2\Controllers;

use App\ChatRoom;
use App\Http\Controllers\Controller;
use App\User;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;

class ChatRoomController extends Controller
{
    /**
     * Controller Constructor.
     */
    public function __construct()
    {
    }

    /**
     *
     * @OA\Get(
     *   path="/api/tenant/chat-rooms",
     *   summary="list of chat rooms",
     *   tags={"CHAT"},
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   @OA\Response(response=404, description="Not found"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     */
    public function listRooms(Request $request)
    {
        try {
            $user_id = Auth::id();

            $order_by = $request->query('order_by', 'created_at');
            $order = $request->query('order', 'asc');

            $chat_db_connection = DB::connection('chatServer');

            $chat_rooms = ChatRoom::orderBy($order_by, $order)
                ->where(function ($query) use ($user_id) {
                    $query->where('sender_user_uuid', $user_id)
                        ->orWhere('recipient_user_uuid', $user_id);
                })
                ->get();
            foreach ($chat_rooms as $chat_room) {
                $unread_messages = $chat_db_connection->table('messages')
                    ->where('chat_room_id', $chat_room->chat_room_id)
                    ->where('sender_user_id', '!=', $user_id)
                    ->whereNull('read_at')
                    ->whereNull('deleted_at')
                    ->get();

                $chat_room->unread_messages_count = $unread_messages->count();
            }
            $data = $chat_rooms->toArray();

            return ResponseBuilder::asSuccess(200)->withData($data)->build();
        } catch (Exception $e) {
            Log::error("Error interacting with chat server database: " . $e->getMessage());
            return;
        }
    }

    /**
     *
     * @OA\Get(
     *   path="/api/tenant/chat-users",
     *   summary="list of chat users that can communicate with each other",
     *   tags={"CHAT"},
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   @OA\Response(response=404, description="Not found"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     */
    public function listUsers(Request $request)
    {
        try {
            $order_by = $request->query('order_by', 'created_at');
            $order = $request->query('order', 'asc');

            $connected_user = auth()->user();

            $users = User::query()
                ->where('active', true)
                ->where('id', '!=', $connected_user->id)
                ->orderBy($order_by, $order);

            if ($connected_user->hasRole('ADMIN') || $connected_user->hasRole('MEDECIN') || $connected_user->hasRole('MEDECIN_REMPLACANT')) {
                $users = $users->whereHas('roles', function ($query) {
                    // $query->where('name', 'ASSISTANTE');
                    $query->whereIn('name', ['ADMIN', 'MEDECIN', 'MEDECIN_REMPLACANT', 'ASSISTANTE']);
                });
            } elseif ($connected_user->hasRole('ASSISTANTE')) {
                $users = $users->where(function ($query) {
                    $query->whereHas('roles', function ($query) {
                        $query->whereIn('name', ['ADMIN', 'MEDECIN', 'MEDECIN_REMPLACANT']);
                    });
                });
            } else {
                $users = $users->where('id', null);
            }

            $data = $users->get()->map(function ($user) {
                return $user->only(['id', 'name', 'first_name', 'last_name', 'email', 'created_at', 'isDoctor']);
            });

            return ResponseBuilder::asSuccess(200)->withData($data)->build();
        } catch (Exception $e) {
            Log::error("Error interacting with chat server database: " . $e->getMessage());
            return;
        }
    }

    /**
     *
     * @OA\Get(
     *   path="/api/tenant/chat-rooms/{chatRoom}",
     *   summary="show chat room",
     *   tags={"CHAT"},
     *   @OA\Parameter(
     *          name="chatRoom",
     *          in="path",
     *          required=true,
     *          description="Chat Room ID",
     *          @OA\Schema(
     *              type="integer"
     *          )
     *   ),
     *   @OA\Response(response=200, description="successful operation"),
     *   @OA\Response(response=400, description="Validation errors"),
     *   @OA\Response(response=401, description="Unauthenticated"),
     *   @OA\Response(response=403, description="Forbidden"),
     *   security={{"bearerAuth":{}}}
     *
     * )
     */
    public function findOrCreateChatRoom($user_id)
    {
        try {
            $connected_user = Auth::user();
            $connected_user_id = $connected_user->id;
            $tenantID = tenant('id');

            $timestamp = Carbon::now();

            $chat_db_connection = DB::connection('chatServer');

            $chat_room = ChatRoom::where(function ($query) use ($connected_user_id, $user_id) {
                $query->where('sender_user_uuid', $connected_user_id)
                    ->where('recipient_user_uuid', $user_id);
            })->orWhere(function ($query) use ($connected_user_id, $user_id) {
                $query->where('sender_user_uuid', $user_id)
                    ->where('recipient_user_uuid', $connected_user_id);
            })->first();

            if (!$chat_room) {
                $chat_db_chat_room = $chat_db_connection->table('chat_rooms')->where(function ($query) use (
                    $connected_user_id,
                    $user_id
                ) {
                    $query->where('sender_user_uuid', $connected_user_id)
                        ->where('recipient_user_uuid', $user_id);
                })->orWhere(function ($query) use ($connected_user_id, $user_id) {
                    $query->where('sender_user_uuid', $user_id)
                        ->where('recipient_user_uuid', $connected_user_id);
                })->first();

                if (!$chat_db_chat_room) {
                    do {
                        $token = bin2hex(random_bytes(32));
                        $token_exists = $chat_db_connection->table('chat_rooms')->where('token', $token)->exists();
                    } while ($token_exists);

                    $chat_db_chat_room_id = $chat_db_connection->table('chat_rooms')->insertGetId([
                        'token' => $token,
                        'sender_user_uuid' => $connected_user_id,
                        'sender_tenant_id' => $tenantID,
                        'recipient_user_uuid' => $user_id,
                        'recipient_tenant_id' => $tenantID,
                        'created_at' => $timestamp,
                        'updated_at' => $timestamp,
                    ]);
                }

                $chat_room = ChatRoom::create([
                    'sender_user_uuid' => $connected_user_id,
                    'recipient_user_uuid' => $user_id,
                    'token' => $chat_db_chat_room->token ?? $token,
                    'chat_room_id' => $chat_db_chat_room->id ?? $chat_db_chat_room_id,
                    'created_at' => $timestamp,
                    'updated_at' => $timestamp,
                ]);
            }

            return ResponseBuilder::asSuccess(200)->withData($chat_room->toArray())->build();
        } catch (Exception $e) {
            Log::error("Error interacting with chat server database: " . $e->getMessage());
            // Handle the error as needed (e.g., rethrow, return, etc.)
            return;
        }
    }
}

<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

/**
 * Class ChatRoom
 * @package App
 * @OA\Schema(
 *     schema="ChatRoomRequest",
 *     type="object",
 *     title="ChatRoom Request",
 *     required={"token", "chat_room_id"},
 *     properties={
 *         @OA\Property(property="token", type="string"),
 *         @OA\Property(property="chat_room_id", type="integer",),
 *         @OA\Property(property="sender_user_uuid", type="integer",),
 *         @OA\Property(property="recipient_user_uuid", type="integer",)
 *     }
 * )
 */
class ChatRoom extends Model
{
    protected $fillable = [
        'token', 'chat_room_id', 'sender_user_uuid', 'recipient_user_uuid'
    ];
}

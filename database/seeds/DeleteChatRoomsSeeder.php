<?php

use Illuminate\Database\Seeder;

class DeleteChatRoomsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        DB::table('chat_rooms')->delete();
    }
}

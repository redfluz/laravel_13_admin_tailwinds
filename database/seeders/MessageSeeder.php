<?php

namespace Database\Seeders;

use App\Models\Message;
use App\Models\User;
use Illuminate\Database\Seeder;

class MessageSeeder extends Seeder
{
    public function run(): void
    {
        $users = User::all();

        if ($users->count() < 2) {
            return;
        }

        
        $users->each(function (User $sender) use ($users): void {
            $users->where('id', '!=', $sender->id)->each(function (User $receiver) use ($sender): void {
                
                for ($i = 0; $i < 3; $i++) {
                    $outgoing = Message::factory()->create([
                        'sender_id' => $sender->id,
                        'receiver_id' => $receiver->id,
                        'is_read' => true,
                    ]);

                    Message::factory()->create([
                        'sender_id' => $receiver->id,
                        'receiver_id' => $sender->id,
                        'is_read' => true,
                    ]);

                    
                    if ($i === 2) {
                        Message::factory()->create([
                            'sender_id' => $sender->id,
                            'receiver_id' => $receiver->id,
                            'parent_id' => $outgoing->id,
                            'message' => 'Replying to your message!',
                            'is_read' => false,
                        ]);
                    }
                }
            });
        });
    }
}

<?php

namespace Database\Seeders;

use App\Models\Ticket;
use App\Models\TicketReply;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class ReplySeeder extends Seeder
{
    public function run(): void
    {
        $tickets = Ticket::all();
        $supportUsers = User::whereHas('role', function ($q) {
            $q->where('name', 'Support');
        })->get();

        if ($supportUsers->isEmpty()) {
            return;
        }

        foreach ($tickets as $ticket) {
            if (rand(0, 1) === 0) {
                continue;
            }

            $repliesCount = rand(1, 5);

            for ($i = 0; $i < $repliesCount; $i++) {
                $createdAt = Carbon::parse($ticket->created_at)->addHours(rand(1, 48));
                $isSupport = $i % 2 === 0;
                $user = $isSupport ? $supportUsers->random() : $ticket->user;
                $isInternal = $isSupport && rand(0, 4) === 0;

                TicketReply::forceCreate([
                    'ticket_id' => $ticket->id,
                    'user_id' => $user->id,
                    'message' => $isInternal
                        ? "Internal note #{$i} for ticket #{$ticket->id} (not visible to customer)."
                        : "This is reply #{$i} for ticket #{$ticket->id}",
                    'is_internal' => $isInternal,
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt,
                ]);
            }
        }
    }
}

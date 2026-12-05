<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use App\Support\SlaCalculator;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class TicketSeeder extends Seeder
{
    public function run(): void
    {
        $users = User::whereHas('role', fn ($q) => $q->where('name', 'Utilisateur'))->get();
        $supportUsers = User::whereHas('role', fn ($q) => $q->where('name', 'Support'))->get();
        $categories = Category::all();

        if ($users->isEmpty() || $categories->isEmpty()) {
            return;
        }

        $priorities = ['low', 'medium', 'high', 'urgent'];
        $statuses = ['open', 'resolved'];

        for ($i = 0; $i < 40; $i++) {
            $priority = $priorities[array_rand($priorities)];
            $status = $statuses[array_rand($statuses)];
            $createdAt = Carbon::now()->subDays(rand(0, 21))->subHours(rand(0, 20));
            $dueDate = SlaCalculator::dueDateFor($priority, $createdAt);
            $assignedTo = $status === 'resolved' || rand(0, 1)
                ? ($supportUsers->isNotEmpty() ? $supportUsers->random()->id : null)
                : null;

            $isBreached = $status === 'open' && Carbon::now()->greaterThan($dueDate);

            Ticket::forceCreate([
                'title' => "Support ticket #{$i} ({$priority})",
                'description' => "Seeded ticket #{$i} for SLA / category demo.",
                'status' => $status,
                'priority' => $priority,
                'category_id' => $categories->random()->id,
                'user_id' => $users->random()->id,
                'assigned_to' => $assignedTo,
                'due_date' => $dueDate,
                'is_breached' => $isBreached,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);
        }

        // Explicit breached urgent ticket for demos
        if ($supportUsers->isNotEmpty()) {
            $createdAt = Carbon::now()->subDays(3);
            Ticket::forceCreate([
                'title' => 'URGENT — SLA breached demo',
                'description' => 'This open urgent ticket is intentionally past its due date for marketplace screenshots.',
                'status' => 'open',
                'priority' => 'urgent',
                'category_id' => $categories->first()->id,
                'user_id' => $users->first()->id,
                'assigned_to' => $supportUsers->first()->id,
                'due_date' => SlaCalculator::dueDateFor('urgent', $createdAt),
                'is_breached' => true,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);
        }
    }
}

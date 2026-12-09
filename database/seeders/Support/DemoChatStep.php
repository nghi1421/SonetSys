<?php

declare(strict_types=1);

namespace Database\Seeders\Support;

use App\Core\Auth\Domain\Models\User;
use App\Modules\Chat\Application\Services\ChatService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

final class DemoChatStep
{
    private const MAX_CONVERSATIONS = 25;

    private const MIN_MESSAGES = 3;

    private const MAX_MESSAGES = 10;

    public const DEMO_CONVERSATIONS = 4;

    private const MAX_GAP_MINUTES = 20;

    private const MAX_START_MINUTES_AGO = 2880;

    public function __construct(
        private readonly ChatService $chat,
    ) {}

    /**
     * @param  list<array{0: int, 1: int}>  $mutualPairs
     */
    public function run(array $mutualPairs): void
    {
        $demoId = User::query()->where('email', config('demo.user.email'))->value('id');

        try {
            foreach ($this->pickPairs($mutualPairs, $demoId) as [$userA, $userB]) {
                $this->seedConversation($userA, $userB, $demoId);
            }
        } finally {
            Carbon::setTestNow();
        }
    }

    private function pickPairs(array $mutualPairs, ?int $demoId): Collection
    {
        [$demoPairs, $otherPairs] = collect($mutualPairs)
            ->partition(fn (array $pair) => in_array($demoId, $pair, true));

        return $demoPairs->shuffle()
            ->take(self::DEMO_CONVERSATIONS)
            ->merge($otherPairs->shuffle())
            ->take(self::MAX_CONVERSATIONS);
    }

    private function seedConversation(int $userA, int $userB, ?int $demoId): void
    {
        $conversation = $this->chat->startOrGetConversation($userA, $userB);
        $messageCount = fake()->numberBetween(self::MIN_MESSAGES, self::MAX_MESSAGES);
        [$sender, $other] = $this->firstSender($userA, $userB, $demoId, $messageCount);
        $clock = now()->subMinutes(
            $messageCount * self::MAX_GAP_MINUTES + fake()->numberBetween(0, self::MAX_START_MINUTES_AGO),
        );

        for ($i = 0; $i < $messageCount; $i++) {
            $clock = $clock->addMinutes(fake()->numberBetween(1, self::MAX_GAP_MINUTES));
            Carbon::setTestNow($clock);

            $this->chat->sendMessage(
                $conversation->id,
                $sender,
                fake()->randomElement(DemoContent::chatLines()),
            );

            [$sender, $other] = [$other, $sender];
        }
    }

    private function firstSender(int $userA, int $userB, ?int $demoId, int $messageCount): array
    {
        if (! in_array($demoId, [$userA, $userB], true)) {
            return fake()->boolean() ? [$userA, $userB] : [$userB, $userA];
        }

        $friendId = $userA === $demoId ? $userB : $userA;
        $friendSpeaksLast = $messageCount % 2 === 1;

        return $friendSpeaksLast ? [$friendId, $demoId] : [$demoId, $friendId];
    }
}

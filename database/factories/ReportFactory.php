<?php

namespace Database\Factories;

use App\Enums\ReportReason;
use App\Enums\ReportStatus;
use App\Models\Question;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;

class ReportFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'reportable_type' => 'question',
            'reportable_id' => Question::factory(),
            'reason' => ReportReason::Spam,
            'status' => ReportStatus::Open,
        ];
    }

    public function forReportable(Model $model): static
    {
        return $this->state(fn () => [
            'reportable_type' => $model->getMorphClass(),
            'reportable_id' => $model->getKey(),
        ]);
    }

    public function dismissed(): static
    {
        return $this->state(fn () => ['status' => ReportStatus::Dismissed]);
    }
}
<?php

namespace App\Events;

use App\Models\Answer;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class AnswerAccepted
{
    use Dispatchable, SerializesModels;

    public function __construct(public Answer $answer) {}
}
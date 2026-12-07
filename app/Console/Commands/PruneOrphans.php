<?php

namespace App\Console\Commands;

use App\Models\Answer;
use App\Models\Comment;
use App\Models\Question;
use App\Models\Vote;
use Illuminate\Console\Command;
use App\Models\Post;

class PruneOrphans extends Command
{
    protected $signature = 'qa:prune-orphans {--dry-run : only report what would be deleted}';
    
    protected $description = 'Delete votes and comments whose question, answer or post no longer exists';

    public function handle(): int
    {
        $total = 0;        

        foreach ([Question::class, Answer::class, Post::class] as $targetClass) {        
            $target = new $targetClass;

            foreach ([Vote::class => 'votable', Comment::class => 'commentable'] as $modelClass => $name) {
                $table = (new $modelClass)->getTable();

                $orphans = $modelClass::where("{$name}_type", $target->getMorphClass())
                    ->whereNotExists(fn ($query) => $query->selectRaw('1')
                        ->from($target->getTable())
                        ->whereColumn($target->getTable().'.id', "{$table}.{$name}_id"));

                $count = $orphans->count();

                if ($count && ! $this->option('dry-run')) {
                    $orphans->delete();
                }

                $this->line("{$table} of {$target->getMorphClass()}: {$count} orphan(s)");
                $total += $count;
            }
        }

        $this->info(($this->option('dry-run') ? 'would delete ' : 'deleted ')."{$total} orphan(s) in total");

        return self::SUCCESS;
    }
}
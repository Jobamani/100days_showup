<?php

namespace Database\Seeders;

use App\Models\Answer;
use App\Models\Question;
use App\Models\Tag;
use App\Models\User;
use App\Models\Vote;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        // Safety: never seed anything except the throwaway demo database.
        if (DB::connection()->getDatabaseName() !== 'showup_demo') {
            $this->command->error('Refusing to run: connected database is not showup_demo.');
            return;
        }

        User::factory()->admin()->create(['name' => 'Demo Admin', 'email' => 'admin@demo.test']);
        User::factory()->editor()->create(['name' => 'Demo Editor', 'email' => 'editor@demo.test']);

        $people = collect(['Asha Rao', 'Ravi Kumar', 'Meera Nair', 'Kiran Patel', 'Sana Khan', 'Dev Mehta'])
            ->map(fn ($name) => User::factory()->create([
                'name' => $name,
                'email' => Str::slug($name).'@demo.test',
            ]));

        $hasSlug = Schema::hasColumn('questions', 'slug');

        $data = [
            [
                'title' => 'How do I fix the N+1 query problem when listing posts with their authors?',
                'body' => "My index page runs one query per post to load the author. Telescope shows 51 queries for 50 posts.\n\nHow do I avoid this?",
                'tags' => ['laravel', 'eloquent', 'performance'],
                'answers' => [
                    "Eager load the relation:\n\n```php\nPost::with('user')->latest()->paginate(20);\n```\n\nTurn on `Model::preventLazyLoading()` in local so the problem fails loudly next time.",
                    "`withCount('comments')` is also worth knowing if you only need the number, not the rows.",
                ],
                'accept' => true,
            ],
            [
                'title' => 'What is the difference between queue:work and queue:listen?',
                'body' => 'I see both in tutorials. Which one should I run in production?',
                'tags' => ['laravel', 'queues'],
                'answers' => [
                    "Use `queue:work` in production. It boots the app once and keeps it in memory, so it is much faster. The catch is that you must restart it after a deploy (`php artisan queue:restart`).\n\n`queue:listen` reboots the framework for every job, which is slower but picks up code changes.",
                ],
                'accept' => true,
            ],
            [
                'title' => 'Why does route model binding return a 404 for soft-deleted records?',
                'body' => 'I soft delete orders, but the admin page for a deleted order shows 404.',
                'tags' => ['laravel', 'eloquent', 'routing'],
                'answers' => [
                    "Bindings exclude trashed models by default. Add `->withTrashed()` to the route:\n\n```php\nRoute::get('/orders/{order}', ...)->withTrashed();\n```",
                    "If only admins should see them, resolve the model yourself in the controller and authorize it with a policy.",
                ],
                'accept' => true,
            ],
            [
                'title' => 'How should I structure authorization for admin and editor roles?',
                'body' => 'I have an enum for roles and I am repeating role checks in controllers. Is there a cleaner way?',
                'tags' => ['laravel', 'authorization', 'policies'],
                'answers' => [
                    "Move the checks into policies and gates, then use `authorize()` or `can:` middleware. Controllers should ask \"can this user do X?\", not \"is this user an admin?\".",
                ],
                'accept' => false,
            ],
            [
                'title' => 'Is it safe to use mass assignment with $request->all()?',
                'body' => 'I call `Post::create($request->all())`. It works, but a friend said it is risky.',
                'tags' => ['laravel', 'security'],
                'answers' => [
                    'Not safe. A user can add fields you never meant to expose, such as `role` or `is_admin`. Use a Form Request and `$request->validated()`, and keep `$fillable` as small as possible.',
                    'Also check your `$guarded = []` models. That setting turns every column into a mass-assignment target.',
                ],
                'accept' => false,
            ],
            [
                'title' => 'How do I run the Laravel scheduler on a server?',
                'body' => 'My scheduled commands work with `schedule:work` locally. What do I do on a VPS?',
                'tags' => ['laravel', 'scheduling', 'deployment'],
                'answers' => [
                    "Add one cron entry that runs every minute:\n\n```\n* * * * * cd /var/www/app && php artisan schedule:run >> /dev/null 2>&1\n```\n\nLaravel decides which tasks are due.",
                ],
                'accept' => true,
            ],
        ];

        foreach ($data as $i => $item) {
            $author = $people->random();

            $attrs = [
                'user_id' => $author->id,
                'title' => $item['title'],
                'body' => $item['body'],
                'created_at' => now()->subDays(20 - ($i * 3)),
            ];
            if ($hasSlug) {
                $attrs['slug'] = Str::slug($item['title']);
            }

            $question = Question::factory()->create($attrs);

            $tagIds = collect($item['tags'])->map(
                fn ($name) => Tag::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name])->id
            );
            $question->tags()->attach($tagIds);

            $answerIds = [];
            foreach ($item['answers'] as $text) {
                $answer = Answer::factory()->create([
                    'question_id' => $question->id,
                    'user_id' => $people->where('id', '!=', $author->id)->random()->id,
                    'body' => $text,
                    'created_at' => $question->created_at->copy()->addHours(rand(2, 30)),
                ]);
                $answerIds[] = $answer->id;

                foreach ($people->shuffle()->take(rand(1, 4)) as $voter) {
                    Vote::forceCreate([
                        'user_id' => $voter->id,
                        'votable_type' => 'answer',
                        'votable_id' => $answer->id,
                        'value' => 1,
                    ]);
                }
            }

            foreach ($people->shuffle()->take(rand(2, 5)) as $voter) {
                Vote::forceCreate([
                    'user_id' => $voter->id,
                    'votable_type' => 'question',
                    'votable_id' => $question->id,
                    'value' => 1,
                ]);
            }

            if ($item['accept'] && $answerIds) {
                $question->forceFill(['accepted_answer_id' => $answerIds[0]])->save();
            }
        }

        // One hidden question so the moderation features have something to show.
        $spam = ['user_id' => $people->random()->id, 'title' => 'Buy cheap followers now?', 'body' => 'Visit my site for amazing deals.'];
        if ($hasSlug) {
            $spam['slug'] = Str::slug($spam['title']);
        }
        Question::factory()->create($spam)->forceFill(['hidden_at' => now()])->save();
    }
}
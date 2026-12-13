<?php

use App\Http\Controllers\PostController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use App\Models\Post;
use App\Http\Controllers\AnswerController;
use App\Http\Controllers\QuestionController;
use App\Http\Controllers\VoteController;
use App\Http\Controllers\AcceptAnswerController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\TagController;
use App\Http\Controllers\UserProfileController;
use App\Http\Controllers\InboxController;
use App\Http\Controllers\MarkAllNotificationsReadController;
use App\Http\Controllers\MarkNotificationReadController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\AdminReportController;
use App\Http\Controllers\AdminUserBanController;
use App\Http\Controllers\AdminReportActionController;
use App\Http\Controllers\AdminAuditLogController;



Route::get('/', [PostController::class, 'index'])->name('posts.index');

Route::get('/about', function () {
    return 'About page';
});

Route::get('/search', SearchController::class)
    ->middleware('throttle:30,1,search')
    ->name('search');

Route::get('/tags/{tag:slug}', TagController::class)
    ->middleware('throttle:60,1,tags')
    ->name('tags.show');

Route::get('/users/{user}/{slug?}', UserProfileController::class)
    ->middleware('throttle:60,1,profiles')
    ->name('users.show');    

Route::get('/dashboard', function (Request $request) {
    $lastPost = null;

    if ($id = $request->cookie('last_post')) {
        $lastPost = Post::published()->find($id);
    }

    return view('dashboard', ['lastPost' => $lastPost]);
})->middleware(['auth', 'not-banned', 'verified'])->name('dashboard');

Route::get('/admin/dashboard', function () {
    return 'Admin area';
})->middleware(['auth', 'not-banned', 'can:manage-tags']);

// Posts: write actions require login. These must come BEFORE /posts/{id}
Route::middleware(['auth', 'not-banned'])->group(function () {
    Route::get('/posts/create', [PostController::class, 'create'])->name('posts.create');
    Route::post('/posts', [PostController::class, 'store'])->name('posts.store');
    Route::get('/posts/{id}/edit', [PostController::class, 'edit'])->name('posts.edit');
    Route::put('/posts/{id}', [PostController::class, 'update'])->name('posts.update');
    Route::delete('/posts/{id}', [PostController::class, 'destroy'])->name('posts.destroy');
    Route::post('/posts/{id}/comments', [PostController::class, 'storeComment'])->name('comments.store');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Anyone can read a post
Route::get('/posts/{id}', [PostController::class, 'show'])->name('posts.show');

Route::get('/questions/{question}/{slug?}', [QuestionController::class, 'show'])
    ->whereNumber('question')
    ->name('questions.show');

Route::middleware(['auth', 'not-banned', 'can:moderate'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/reports', [AdminReportController::class, 'index'])->name('reports.index');

        Route::middleware('throttle:30,1,moderation')->group(function () {
            Route::post('/reports/{report}/dismiss', [AdminReportActionController::class, 'dismiss'])->name('reports.dismiss');
            Route::post('/reports/{report}/remove', [AdminReportActionController::class, 'remove'])->name('reports.remove');
            Route::post('/reports/{report}/ban-author', [AdminReportActionController::class, 'ban'])->name('reports.ban');
            Route::delete('/users/{user}/ban', [AdminUserBanController::class, 'destroy'])->name('users.unban');
        });
        Route::get('/audit-log', [AdminAuditLogController::class, 'index'])->name('audit.index');  
    });    
Route::middleware(['auth', 'not-banned'])->group(function () {
    // posts/create, store, edit, update, destroy, comments, profile routes
    Route::get('/questions/create', [QuestionController::class, 'create'])->name('questions.create');

    Route::post('/questions', [QuestionController::class, 'store'])
        ->middleware('throttle:5,1,questions')
        ->name('questions.store');

    // writes on content: refused with a 404 when the user cannot see that content
    Route::middleware('content-visible')->group(function () {
        Route::post('/questions/{question}/answers', [AnswerController::class, 'store'])
            ->whereNumber('question')
            ->middleware('throttle:10,1,answers')
            ->name('questions.answers.store');

        Route::post('/questions/{question}/vote', [VoteController::class, 'question'])
            ->whereNumber('question')
            ->middleware('throttle:20,1,votes')
            ->name('questions.vote');

        Route::post('/answers/{answer}/vote', [VoteController::class, 'answer'])
            ->whereNumber('answer')
            ->middleware('throttle:20,1,votes')
            ->name('answers.vote');

        Route::post('/answers/{answer}/accept', AcceptAnswerController::class)
            ->whereNumber('answer')
            ->middleware('throttle:30,1,accept')
            ->name('answers.accept');

        Route::post('/questions/{question}/comments', [CommentController::class, 'question'])
            ->whereNumber('question')->middleware('throttle:10,1,comments')->name('questions.comments.store');

        Route::post('/answers/{answer}/comments', [CommentController::class, 'answer'])
            ->whereNumber('answer')->middleware('throttle:10,1,comments')->name('answers.comments.store');

        Route::delete('/comments/{comment}', [CommentController::class, 'destroy'])
            ->whereNumber('comment')->name('comments.destroy');
    });

    Route::get('/inbox', InboxController::class)->name('inbox.index');
    Route::post('/inbox/read-all', MarkAllNotificationsReadController::class)
        ->middleware('throttle:60,1,inbox')->name('inbox.read-all');
    Route::post('/inbox/{id}/read', MarkNotificationReadController::class)
        ->middleware('throttle:60,1,inbox')->name('inbox.read');

    // reporting stays open on hidden content: later reports still count
    Route::middleware('throttle:10,1,reports')->group(function () {
        Route::post('/questions/{question}/report', [ReportController::class, 'question'])->name('questions.report');
        Route::post('/answers/{answer}/report', [ReportController::class, 'answer'])->name('answers.report');
        Route::post('/comments/{comment}/report', [ReportController::class, 'comment'])->name('comments.report');
    });
});

require __DIR__.'/auth.php';
<?php

use App\Livewire\BibleBooks;
use App\Livewire\BibleChapters;
use App\Livewire\BibleReader;
use App\Livewire\BookDetail;
use App\Livewire\CertificateDetail;
use App\Livewire\ChurchInfo;
use App\Livewire\CourseDetail;
use App\Livewire\CourseLesson;
use App\Livewire\Courses;
use App\Livewire\EventDetail;
use App\Livewire\Events;
use App\Livewire\Give;
use App\Livewire\Home;
use App\Livewire\Library;
use App\Livewire\Login;
use App\Livewire\Placeholder;
use App\Livewire\PrayerRequests;
use App\Livewire\Profile;
use App\Livewire\ReadingPassage;
use App\Livewire\ReadingPlan;
use App\Livewire\SeriesDetail;
use App\Livewire\SermonPlayer;
use App\Livewire\Sermons;
use App\Livewire\SermonView;
use App\Livewire\SmallGroups;
use App\Livewire\Splash;
use App\Support\ContentApi;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

Route::get('/', Splash::class)->name('splash');
Route::get('/home', Home::class)->name('home');
Route::get('/login', Login::class)->name('login');
Route::get('/profile', Profile::class)->name('profile');
Route::get('/prayer-requests', PrayerRequests::class)->name('prayer-requests');
Route::get('/sermons', Sermons::class)->name('sermons');
Route::get('/library', Library::class)->name('library');
Route::get('/library/books/{slug}', BookDetail::class)->name('library.book');
Route::get('/sermons/series/{slug}', SeriesDetail::class)->name('sermons.series');
Route::get('/sermons/series/{slug}/{number}', SermonPlayer::class)->whereNumber('number')->name('sermons.play');
Route::get('/course', Courses::class)->name('course');
Route::get('/course/certificate/{enrollmentId}', CertificateDetail::class)->whereNumber('enrollmentId')->name('course.certificate');
Route::get('/course/{slug}', CourseDetail::class)->name('course.show');
Route::get('/course/{slug}/lessons/{lessonSlug}', CourseLesson::class)->name('course.lesson');
Route::get('/bible', BibleBooks::class)->name('bible');
Route::get('/bible/{book}', BibleChapters::class)->where('book', '[A-Za-z0-9]{3}')->name('bible.book');
Route::get('/bible/{book}/{chapter}', BibleReader::class)->where('book', '[A-Za-z0-9]{3}')->whereNumber('chapter')->name('bible.read');
Route::get('/bible-reading-plan', ReadingPlan::class)->name('bible-reading-plan');
Route::get('/bible-reading-plan/{day}', ReadingPassage::class)->whereNumber('day')->name('bible-reading-plan.day');
Route::get('/small-groups', SmallGroups::class)->name('small-groups');
Route::get('/sermons/watch/{id}', SermonView::class)->whereNumber('id')->name('sermons.watch');
Route::get('/give', Give::class)->name('give');
Route::get('/events', Events::class)->name('events');
Route::get('/events/{id}', EventDetail::class)->whereNumber('id')->name('events.show');

foreach (['notifications', 'app-settings'] as $page) {
    Route::get("/{$page}", Placeholder::class)
        ->defaults('title', Str::headline($page))
        ->defaults('page', $page)
        ->name($page);
}

foreach (['location', 'call-us', 'email-us', 'help-support', 'share-app'] as $page) {
    Route::get("/{$page}", ChurchInfo::class)
        ->defaults('title', Str::headline($page))
        ->defaults('page', $page)
        ->name($page);
}

// Where a native screen sends the web view when it closes: one step back, to the page the person came from.
Route::view('/app/return', 'app-return')->name('app.return');

// Called by the page once it is showing, to replace any older saved content it was given.
Route::get('/app/revalidate', function () {
    ContentApi::revalidate();

    return response()->noContent();
})->name('app.revalidate');

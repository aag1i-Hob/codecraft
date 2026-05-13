<?php

namespace App\Providers;

use App\Models\ExamSession;
use App\Models\Classroom;
use App\Models\Exam;
use App\Models\Question;
use App\Policies\ExamSessionPolicy;
use App\Policies\ClassroomPolicy;
use App\Policies\ExamPolicy;
use App\Policies\QuestionPolicy;
use App\Services\AI\OpenAIService;
use App\Services\OCR\TesseractOCRService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Register AI and OCR services as singletons
        $this->app->singleton(OpenAIService::class);
        $this->app->singleton(TesseractOCRService::class);
    }

    public function boot(): void
    {
        // Register policies
        Gate::policy(ExamSession::class, ExamSessionPolicy::class);

        // Teacher refactor policies
        Gate::policy(Classroom::class, ClassroomPolicy::class);
        Gate::policy(Exam::class,      ExamPolicy::class);
        Gate::policy(Question::class,  QuestionPolicy::class);

        // Custom Blade directive for human-readable duration
        \Illuminate\Support\Facades\Blade::directive('duration', function ($seconds) {
            return "<?php echo gmdate('i:s', $seconds); ?>";
        });
    }
}
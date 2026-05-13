@extends('layouts.app')

@section('title', 'Хичээлийн төлөвлөгөө')
@section('page-title', '📅 Хувийн хичээлийн төлөвлөгөө')
@section('page-subtitle', 'AI таны дүнд суурилсан төлөвлөгөө гаргана')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">

    <!-- Generate Button -->
    <div class="bg-gradient-to-br from-indigo-900/50 to-purple-900/50 border border-indigo-500/30 rounded-2xl p-6">
        <div class="flex items-start gap-4">
            <div class="w-12 h-12 bg-indigo-600 rounded-xl flex items-center justify-center text-2xl flex-shrink-0">🤖</div>
            <div class="flex-1">
                <h3 class="text-white font-bold text-lg mb-1">AI Хувийн Төлөвлөгөө</h3>
                <p class="text-slate-300 text-sm leading-relaxed mb-4">
                    Таны шалгалтын дүн, сул сэдэв, шалгалтын огноог үндэслэн AI 14 хоногийн хичээлийн төлөвлөгөө гаргана.
                </p>
                <button id="generate-btn" onclick="generatePlan()"
                        class="bg-indigo-600 hover:bg-indigo-500 text-white font-bold px-6 py-3 rounded-xl transition-all flex items-center gap-2">
                    <span>✨</span>
                    @if($plan) Шинэ төлөвлөгөө үүсгэх @else Төлөвлөгөө үүсгэх @endif
                </button>
            </div>
        </div>
    </div>

    <!-- Loading State -->
    <div id="plan-loading" class="hidden bg-slate-900 border border-white/5 rounded-2xl p-10 text-center">
        <div class="text-4xl mb-3 animate-bounce">🤖</div>
        <div class="text-white font-bold text-lg">AI төлөвлөгөө боловсруулж байна...</div>
        <div class="text-slate-400 text-sm mt-1">Таны дүн шинжлэж, хичээлийн чиглэл тогтоож байна</div>
    </div>

    <!-- Plan Display -->
    @if($plan)
    <div id="plan-container">
        <!-- Overview -->
        <div class="bg-slate-900 border border-white/5 rounded-2xl p-6 mb-4">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-lg font-bold text-white">{{ $plan->title }}</h2>
                <span class="text-xs text-slate-400 bg-slate-800 px-3 py-1 rounded-lg">
                    {{ $plan->start_date->format('Y.m.d') }} — {{ $plan->end_date->format('Y.m.d') }}
                </span>
            </div>

            @if($plan->ai_analysis)
            <p class="text-slate-300 text-sm leading-relaxed mb-4">{{ $plan->ai_analysis }}</p>
            @endif

            <!-- Progress -->
            <div>
                <div class="flex items-center justify-between text-sm mb-1">
                    <span class="text-slate-400">Нийт явц</span>
                    <span class="font-bold text-white">{{ $plan->progress_percent }}%</span>
                </div>
                <div class="h-2.5 bg-slate-800 rounded-full overflow-hidden">
                    <div class="h-full bg-gradient-to-r from-indigo-500 to-purple-500 rounded-full transition-all duration-500"
                         style="width: {{ $plan->progress_percent }}%" id="progress-bar"></div>
                </div>
            </div>
        </div>

        <!-- Day-by-day plan -->
        <div class="space-y-3">
            @foreach($plan->plan_data as $index => $day)
            @php
            $isToday    = isset($day['date']) && $day['date'] === today()->toDateString();
            $isPast     = isset($day['date']) && $day['date'] < today()->toDateString();
            $isComplete = $day['completed'] ?? false;
            @endphp

            <div class="bg-slate-900 border rounded-2xl p-5 transition-all
                {{ $isToday ? 'border-indigo-500/60 ring-1 ring-indigo-500/30' : 'border-white/5' }}
                {{ $isComplete ? 'opacity-60' : '' }}">

                <div class="flex items-start gap-4">
                    <!-- Day number -->
                    <div class="w-10 h-10 flex-shrink-0 rounded-xl flex items-center justify-center text-sm font-black
                        {{ $isComplete ? 'bg-emerald-600 text-white' :
                           ($isToday ? 'bg-indigo-600 text-white' : 'bg-slate-800 text-slate-300') }}">
                        @if($isComplete) ✓ @else {{ $day['day'] ?? $loop->iteration }} @endif
                    </div>

                    <!-- Content -->
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2 flex-wrap mb-1">
                            @if($isToday)
                            <span class="text-xs font-bold text-indigo-300 bg-indigo-600/20 px-2 py-0.5 rounded-full">Өнөөдөр</span>
                            @endif
                            <span class="text-xs text-slate-400">
                                {{ isset($day['date']) ? \Carbon\Carbon::parse($day['date'])->format('m/d') : '' }}
                            </span>
                        </div>

                        <div class="text-white font-bold">
                            {{ $day['subject'] ?? '' }}
                            @if(!empty($day['topic'])) — <span class="text-indigo-300">{{ $day['topic'] }}</span> @endif
                        </div>

                        @if(!empty($day['tasks']))
                        <ul class="mt-2 space-y-1">
                            @foreach($day['tasks'] as $task)
                            <li class="text-slate-400 text-sm flex items-start gap-2">
                                <span class="text-indigo-500 mt-0.5">›</span> {{ $task }}
                            </li>
                            @endforeach
                        </ul>
                        @endif

                        @if(!empty($day['duration_hours']))
                        <div class="mt-2 text-xs text-slate-500">⏱ {{ $day['duration_hours'] }} цаг</div>
                        @endif
                    </div>

                    <!-- Complete button -->
                    @if(!$isComplete && ($isToday || $isPast))
                    <button onclick="markComplete({{ $plan->id }}, {{ $index }}, this)"
                            class="flex-shrink-0 text-xs bg-emerald-600/20 hover:bg-emerald-600/40 border border-emerald-500/30 text-emerald-400 px-3 py-2 rounded-xl transition-all font-bold">
                        ✓ Дуусгах
                    </button>
                    @endif
                </div>
            </div>
            @endforeach
        </div>
    </div>
    @else
    <div class="bg-slate-900 border border-white/5 rounded-2xl p-16 text-center" id="plan-container">
        <div class="text-5xl mb-4">📅</div>
        <div class="text-white font-bold text-lg mb-2">Хичээлийн төлөвлөгөө байхгүй байна</div>
        <div class="text-slate-400 text-sm">Дээрх товчийг дарж AI-аар үүсгэнэ үү</div>
    </div>
    @endif

</div>
@endsection

@push('scripts')
<script>
async function generatePlan() {
    const btn = document.getElementById('generate-btn');
    btn.disabled = true;
    btn.innerHTML = '⏳ Боловсруулж байна...';
    document.getElementById('plan-loading').classList.remove('hidden');
    document.getElementById('plan-container').classList.add('hidden');

    try {
        const res = await fetch('/ai/study-plan/generate', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': window.csrfToken, 'Accept': 'application/json' },
        });
        const data = await res.json();

        if (data.success) {
            window.location.reload();
        } else {
            alert('Алдаа: ' + (data.message || 'Дахин оролдоно уу'));
        }
    } catch (e) {
        alert('Холболтын алдаа. Дахин оролдоно уу.');
    } finally {
        btn.disabled = false;
        btn.innerHTML = '✨ Шинэ төлөвлөгөө үүсгэх';
        document.getElementById('plan-loading').classList.add('hidden');
        document.getElementById('plan-container').classList.remove('hidden');
    }
}

async function markComplete(planId, dayIndex, btn) {
    btn.disabled = true;
    btn.textContent = '⏳';

    try {
        const res = await fetch(`/ai/study-plan/${planId}/complete-day`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': window.csrfToken },
            body: JSON.stringify({ day_index: dayIndex })
        });
        const data = await res.json();

        if (data.success) {
            // Update progress bar
            document.getElementById('progress-bar').style.width = data.progress + '%';
            // Visually mark day as complete
            const card = btn.closest('.bg-slate-900');
            card.classList.add('opacity-60');
            const circle = card.querySelector('.w-10');
            circle.className = circle.className.replace('bg-slate-800 text-slate-300', 'bg-emerald-600 text-white');
            circle.innerHTML = '✓';
            btn.remove();
        }
    } catch (e) {
        btn.disabled = false;
        btn.textContent = '✓ Дуусгах';
    }
}
</script>
@endpush

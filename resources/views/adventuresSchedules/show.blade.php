<x-app-layout>
    <main class="mx-auto max-w-5xl space-y-6 px-4 py-8 sm:px-6 lg:px-8">
        <section class="rounded-2xl bg-white p-5 shadow-sm sm:p-8">
            @if (session('success'))
                <div class="mb-5 rounded-lg bg-emerald-100 p-3 text-sm text-emerald-900" role="status">
                    {{ session('success') }}</div>
            @endif
            @if ($errors->any())
                <div class="mb-5 rounded-lg bg-red-50 p-4 text-sm text-red-800" role="alert">
                    <ul class="list-inside list-disc">@foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>@endforeach
                    </ul>
                </div>
            @endif
            <nav class="mb-6 flex flex-wrap gap-4 text-sm font-bold">
                <a href="{{ route('adventure-schedules.index') }}" class="text-brand hover:text-brand-dark">العودة
                    إلى المواعيد</a>
                <a href="{{ route('adventure-schedules.edit', $schedule) }}"
                    class="text-brand hover:text-brand-dark">تعديل الموعد</a>
            </nav>

            <h1 class="text-2xl font-black text-slate-900">{{ $schedule->adventure->title }}</h1>
            <p class="mt-1 text-sm text-slate-500">تفاصيل الموعد وبرنامج المغامرة اليومي والأنشطة المقترحة لكل ساعة.</p>

            <div class="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                <p class="rounded-lg bg-slate-50 p-4"><strong>رقم المغامرة:</strong> {{ $schedule->adventure_id }}</p>
                <p class="rounded-lg bg-slate-50 p-4"><strong> الدليل:</strong>
                    {{ $schedule->guide->ActivityOrganizer->user->name }}</p>
                <p class="rounded-lg bg-slate-50 p-4"><strong>السعة:</strong> {{ $schedule->capacity }}</p>
                <p class="rounded-lg bg-slate-50 p-4"><strong>يبدأ في:</strong>
                    {{ $schedule->starts_at?->format('Y-m-d H:i') ?? '—' }}</p>
                <p class="rounded-lg bg-slate-50 p-4"><strong>ينتهي في:</strong>
                    {{ $schedule->ends_at?->format('Y-m-d H:i') ?? '—' }}</p>
                <p class="rounded-lg bg-slate-50 p-4"><strong>الحالة:</strong> {{ $schedule->status }}</p>
            </div>
        </section>

        <section class="rounded-2xl bg-white p-5 shadow-sm sm:p-8">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-xl font-black text-slate-900">برنامج أيام المغامرة</h2>
            </div>

            @if ($schedule->adventure->days->isNotEmpty())
                <div class="space-y-4">
                    @foreach ($schedule->adventure->days as $day)
                        <article class="rounded-xl border border-slate-200 p-4 sm:p-5">
                            <div>
                                <p class="text-xs font-bold text-emerald-800">اليوم {{ $day->day_number }}</p>
                                <h3 class="mt-1 text-lg font-black text-slate-900">{{ $day->title }}</h3>
                                <p class="mt-2 text-sm leading-6 text-slate-600">{{ $day->description ?: 'لا يوجد وصف لهذا اليوم.' }}</p>
                            </div>

                            @if (!empty($day->hourly_activities))
                                <ol class="mt-4 grid gap-3 sm:grid-cols-2">
                                    @foreach ($day->hourly_activities as $activity)
                                        <li class="rounded-lg bg-slate-50 p-4">
                                            <p class="text-xs font-bold text-emerald-800">{{ $activity['time'] ?? '—' }}</p>
                                            <h4 class="mt-1 font-bold text-slate-900">{{ $activity['activity'] ?? '' }}</h4>
                                            @if (filled($activity['details'] ?? null))
                                                <p class="mt-1 text-sm leading-6 text-slate-600">{{ $activity['details'] }}</p>
                                            @endif
                                        </li>
                                    @endforeach
                                </ol>
                            @else
                                <p class="mt-4 rounded-lg bg-slate-50 p-3 text-sm text-slate-500">لم تُضف أنشطة مقترحة لكل ساعة بعد.</p>
                            @endif
                        </article>
                    @endforeach
                </div>
            @else
                <p class="rounded-lg bg-slate-50 p-5 text-sm text-slate-500">لم تتم إضافة أيام لهذه المغامرة بعد.</p>
            @endif
        </section>
    </main>
</x-app-layout>

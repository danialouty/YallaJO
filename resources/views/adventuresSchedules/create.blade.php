<x-app-layout>
    <main class="mx-auto max-w-3xl px-4 py-8 sm:px-6 lg:px-8">
        <section class="rounded-2xl bg-white p-5 shadow-sm sm:p-8">
            @if (!$schedule)
                <div class="mb-6">
                    <p class="text-xs font-bold uppercase tracking-wide text-emerald-800">المرحلة 1 من 2</p>
                    <h1 class="mt-1 text-2xl font-black text-slate-900">بيانات الموعد</h1>
                    <p class="mt-2 text-sm text-slate-500">أدخل بيانات الموعد أولاً، ثم أضف برنامج أيام المغامرة المرتبطة
                        بها.</p>
                </div>

                @if ($errors->any())
                    <div class="mb-5 rounded-lg bg-red-50 p-4 text-sm text-red-800" role="alert">
                        <ul class="list-inside list-disc">@foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>@endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('adventure-schedules.store') }}" method="POST" class="grid gap-4 sm:grid-cols-2">
                    @csrf
                    <label class="text-sm font-bold text-slate-700 sm:col-span-2">
                        المغامرة
                        <select name="adventure_id" required
                            class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand focus:ring-brand">
                            <option value="">اختر المغامرة</option>
                            @foreach ($adventures as $adventure)
                                <option value="{{ $adventure->id }}" @selected((string) old('adventure_id') === (string) $adventure->id)>{{ $adventure->title }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="text-sm font-bold text-slate-700">الدليل
                        <select
                            class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand focus:ring-brand"
                            id="guide_id" name="guide_id" required>
                            <option value="">اختر الدليل</option>
                            @foreach ($guides as $guide)
                                <option value="{{ $guide->id }}" {{ old('guide_id') == $guide->id ? 'selected' : '' }}>
                                    {{ $guide->activityOrganizer->user->name }}
                                </option>
                            @endforeach
                        </select>
                    </label>
                    <label class="text-sm font-bold text-slate-700">يبدأ في
                        <input type="datetime-local" name="starts_at" value="{{ old('starts_at') }}" required
                            class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand focus:ring-brand">
                    </label>
                    <label class="text-sm font-bold text-slate-700">ينتهي في
                        <input type="datetime-local" name="ends_at" value="{{ old('ends_at') }}" required
                            class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand focus:ring-brand">
                    </label>
                    <label class="text-sm font-bold text-slate-700">السعة
                        <input type="number" name="capacity" value="{{ old('capacity') }}" min="1" required
                            class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand focus:ring-brand">
                    </label>

                    <div class="flex flex-wrap gap-3 sm:col-span-2">
                        <button type="submit"
                            class="rounded-lg bg-brand px-5 py-2.5 text-sm font-bold text-white hover:bg-brand-dark">حفظ
                            ومتابعة</button>
                        <a href="{{ route('adventure-schedules.index') }}"
                            class="rounded-lg bg-slate-100 px-5 py-2.5 text-sm font-bold text-slate-700 hover:bg-slate-200">إلغاء</a>
                    </div>
                </form>
            @else
            <div class="mb-6">
                <p class="text-xs font-bold uppercase tracking-wide text-emerald-800">المرحلة 2 من 2</p>
                <h1 class="mt-1 text-2xl font-black text-slate-900">برنامج أيام المغامرة</h1>
                    <p class="mt-2 text-sm text-slate-500">الموعد مرتبط بمغامرة <strong
                        class="text-slate-800">{{ $schedule->adventure->title }}</strong>. تم إنشاء {{ $dayCount }}
                    يومًا تلقائيًا من مدة الموعد؛ أضف وصف اليوم والأنشطة المقترحة لكل ساعة.</p>
            </div>

            @if ($schedule->adventure->days->isNotEmpty())
                <div class="mb-6 overflow-x-auto rounded-xl border border-slate-200">
                    <h2 class="bg-slate-50 px-4 py-3 text-sm font-bold">الأيام المسجلة مسبقاً</h2>
                    <table class="min-w-full divide-y divide-slate-200 text-right text-sm">
                        <thead class="text-xs text-slate-500">
                            <tr>
                                <th class="px-4 py-2">اليوم</th>
                                <th class="px-4 py-2">العنوان</th>
                                <th class="px-4 py-2">الوصف</th>
                                <th class="px-4 py-2">الأنشطة حسب الساعة</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($schedule->adventure->days as $day)
                                <tr>
                                    <td class="px-4 py-3">{{ $day->day_number }}</td>
                                    <td class="px-4 py-3 font-semibold">{{ $day->title }}</td>
                                    <td class="px-4 py-3 text-slate-600">{{ $day->description ?: '—' }}</td>
                                    <td class="px-4 py-3 text-slate-600">
                                        @forelse ($day->hourly_activities ?? [] as $activity)
                                            <p class="mb-1"><strong>{{ $activity['time'] ?? '—' }}</strong>
                                                {{ $activity['activity'] ?? '' }}</p>
                                        @empty
                                            —
                                        @endforelse
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-5 rounded-lg bg-red-50 p-4 text-sm text-red-800" role="alert">
                    <ul class="list-inside list-disc">@foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>@endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('adventure-schedules.store') }}" method="POST">
                <div class="mb-5">
                        <button type="button" id="generate-itinerary"
                        data-endpoint="{{ route('adventure-schedules.days.generate', $schedule) }}"
                            class="rounded-lg bg-emerald-100 px-5 py-2.5 text-sm font-bold text-emerald-900 hover:bg-emerald-200">✦ أنشئ برنامجًا تفصيليًا بالذكاء الاصطناعي</button>
                    <p id="ai-status" class="mt-3 text-sm text-slate-600" role="status" aria-live="polite"></p>
                </div>
                @csrf
                <input type="hidden" name="phase" value="days">
                <input type="hidden" name="schedule_id" value="{{ $schedule->id }}">
                @php($oldDays = old('days', []))
                <div id="day-rows" class="space-y-4">
                    @for ($index = 0; $index < $dayCount; $index++)
                    @php($day = $oldDays[$index] ?? $schedule->adventure->days->firstWhere('day_number', $index + 1))
                    @php($hourlyActivities = is_array($day) ? ($day['hourly_activities'] ?? []) : ($day?->hourly_activities ?? []))
                    <fieldset class="day-row rounded-xl border border-slate-200 p-4" data-day-row>
                        <legend class="px-2 text-sm font-bold text-slate-700">اليوم {{ $index + 1 }}</legend>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <input type="hidden" name="days[{{ $index }}][day_number]" value="{{ $index + 1 }}">
                            <label class="text-sm font-semibold">العنوان
                                <input type="text" name="days[{{ $index }}][title]"
                                    value="{{ is_array($day) ? ($day['title'] ?? '') : ($day?->title ?? '') }}"
                                    maxlength="255" required data-ai-day-title class="mt-1 w-full rounded-lg border-slate-300 text-sm">
                            </label>
                            <label class="text-sm font-semibold sm:col-span-2">الوصف
                                <textarea name="days[{{ $index }}][description]" rows="2"
                                    data-ai-day-description class="mt-1 w-full rounded-lg border-slate-300 text-sm">{{ is_array($day) ? ($day['description'] ?? '') : ($day?->description ?? '') }}</textarea>
                            </label>
                            <div class="sm:col-span-2" data-hourly-activities data-day-key="{{ $index }}">
                                <input type="hidden" name="days[{{ $index }}][hourly_activities_present]" value="1">
                                <h3 class="mb-2 text-sm font-bold text-slate-700">الأنشطة حسب الساعة</h3>
                                <div class="space-y-3" data-hourly-activity-list>
                                    @foreach ($hourlyActivities as $activityIndex => $activity)
                                        @php($activity = is_array($activity) ? $activity : [])
                                        <div class="grid gap-3 rounded-lg bg-slate-50 p-3 sm:grid-cols-2" data-hourly-activity>
                                            <label class="text-xs font-semibold text-slate-600">الوقت المقترح
                                                <input type="text" name="days[{{ $index }}][hourly_activities][{{ $activityIndex }}][time]"
                                                    value="{{ old('days.' . $index . '.hourly_activities.' . $activityIndex . '.time', $activity['time'] ?? '') }}"
                                                    placeholder="08:00 - 09:00" maxlength="30" required data-activity-field="time"
                                                    class="mt-1 w-full rounded-lg border-slate-300 text-sm">
                                            </label>
                                            <label class="text-xs font-semibold text-slate-600">النشاط
                                                <input type="text" name="days[{{ $index }}][hourly_activities][{{ $activityIndex }}][activity]"
                                                    value="{{ old('days.' . $index . '.hourly_activities.' . $activityIndex . '.activity', $activity['activity'] ?? '') }}"
                                                    maxlength="255" required data-activity-field="activity"
                                                    class="mt-1 w-full rounded-lg border-slate-300 text-sm">
                                            </label>
                                            <label class="text-xs font-semibold text-slate-600 sm:col-span-2">تفاصيل النشاط
                                                <textarea name="days[{{ $index }}][hourly_activities][{{ $activityIndex }}][details]"
                                                    rows="2" maxlength="2000" data-activity-field="details"
                                                    class="mt-1 w-full rounded-lg border-slate-300 text-sm">{{ old('days.' . $index . '.hourly_activities.' . $activityIndex . '.details', $activity['details'] ?? '') }}</textarea>
                                            </label>
                                            <button type="button" data-remove-hourly-activity
                                                class="justify-self-start text-xs font-bold text-red-700 hover:text-red-900">حذف النشاط</button>
                                        </div>
                                    @endforeach
                                </div>
                                <button type="button" data-add-hourly-activity
                                    class="mt-3 rounded-lg bg-white px-3 py-2 text-xs font-bold text-brand shadow-sm ring-1 ring-slate-200 hover:bg-slate-50">＋ إضافة نشاط لكل ساعة</button>
                            </div>
                        </div>
                    </fieldset>
                    @endfor
                </div>

                <div class="mt-5 flex flex-wrap gap-3">
                    <button type="submit"
                        class="rounded-lg bg-brand px-5 py-2.5 text-sm font-bold text-white hover:bg-brand-dark">حفظ
                        الأيام</button>
                    <a href="{{ route('adventure-schedules.show', $schedule) }}"
                        class="rounded-lg bg-slate-100 px-4 py-2.5 text-sm font-bold text-slate-700 hover:bg-slate-200">إنهاء
                        بدون إضافة أيام</a>
                </div>
            </form>
            @endif
        </section>
    </main>

    @if ($schedule)
        @include('adventuresSchedules.partials.hourly-activity-scripts')
    @endif

</x-app-layout>

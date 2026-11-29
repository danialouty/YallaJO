<x-app-layout>
    <main class="mx-auto max-w-3xl px-4 py-8 sm:px-6 lg:px-8">
        <section class="rounded-2xl bg-white p-5 shadow-sm sm:p-8">
            <header class="mb-6 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="text-2xl font-black text-slate-900">تعديل الموعد</h1>
                    <p class="mt-1 text-sm text-slate-500">{{ $adventure_schedules->adventure->title }}</p>
                </div>
                <a href="{{ route('adventure-schedules.index', $adventure_schedules) }}"
                    class="text-sm font-bold text-brand hover:text-brand-dark">العودة إلى الموعد</a>
            </header>

            @if ($errors->any())
                <div class="mb-5 rounded-lg bg-red-50 p-4 text-sm text-red-800" role="alert">
                    <ul class="list-inside list-disc">@foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>@endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('adventure-schedules.update', $adventure_schedules) }}" method="POST"
                class="grid gap-4 sm:grid-cols-2">
                @csrf
                @method('PUT')
                @if ($adventure_schedules->adventure->days->isNotEmpty())
                    <div class="sm:col-span-2">
                        <button type="button" id="generate-itinerary"
                            data-endpoint="{{ route('adventure-schedules.days.generate', $adventure_schedules) }}"
                            class="rounded-lg bg-emerald-100 px-5 py-2.5 text-sm font-bold text-emerald-900 hover:bg-emerald-200">✦ أعد إنشاء البرنامج التفصيلي بالذكاء الاصطناعي</button>
                        <p id="ai-status" class="mt-2 text-sm text-slate-600" role="status" aria-live="polite"></p>
                    </div>
                @endif
                <label class="text-sm font-bold text-slate-700 sm:col-span-2">المغامرة
                    <select name="adventure_id" required
                        class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand focus:ring-brand">
                        @foreach ($adventures as $adventure)
                            <option value="{{ $adventure->id }}" @selected((string) old('adventure_id', $adventure_schedules->adventure_id) === (string) $adventure->id)>{{ $adventure->title }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="text-sm font-bold text-slate-700">الدليل
                    <select
                        class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand focus:ring-brand"
                        id="guide_id" name="guide_id" required>
                        @foreach ($guides as $guide)
                            <option value="{{ $guide->id }}" @selected((string) old('guide_id', $adventure_schedules->guide_id) === (string) $guide->id)>
                                {{ $guide->activityOrganizer?->user?->name ?? ('الدليل رقم ' . $guide->id) }}
                            </option>
                        @endforeach
                    </select>
                </label>
                <label class="text-sm font-bold text-slate-700">يبدأ في
                    <input type="datetime-local" name="starts_at"
                        value="{{ old('starts_at', $adventure_schedules->starts_at?->format('Y-m-d\\TH:i')) }}" required
                        class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand focus:ring-brand">
                </label>
                <label class="text-sm font-bold text-slate-700">ينتهي في
                    <input type="datetime-local" name="ends_at"
                        value="{{ old('ends_at', $adventure_schedules->ends_at?->format('Y-m-d\\TH:i')) }}" required
                        class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand focus:ring-brand">
                </label>
                <label class="text-sm font-bold text-slate-700">السعة
                    <input type="number" min="1" name="capacity" value="{{ old('capacity', $adventure_schedules->capacity) }}"
                        required
                        class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand focus:ring-brand">
                </label>
                <label class="text-sm font-bold text-slate-700">الحالة
                    <select name="status" required
                        class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand focus:ring-brand">
                        <option value="Active" @selected(old('status', $adventure_schedules->status) === 'Active')>Active</option>
                        <option value="Suspended" @selected(old('status', $adventure_schedules->status) === 'Suspended')>Suspended
                        </option>
                    </select>
                </label>
                <div id="day-rows" class="space-y-4 sm:col-span-2">
                    <h2 class="text-lg font-black text-slate-900">برنامج أيام المغامرة</h2>
                    @forelse ($adventure_schedules->adventure->days as $day)
                        @php($hourlyActivities = old('days.' . $day->id . '.hourly_activities', $day->hourly_activities ?? []))
                        <fieldset class="ai-day-row rounded-xl border border-slate-200 p-4" data-day-row>
                            <legend class="px-2 text-sm font-bold text-slate-700">اليوم {{ $day->day_number }}</legend>
                            <div class="grid gap-3 sm:grid-cols-2">

                                <label class="text-sm font-semibold text-slate-700">العنوان
                                    <input type="text" maxlength="255" name="days[{{ $day->id }}][title]"
                                        value="{{ old('days.' . $day->id . '.title', $day->title) }}" required
                                        data-ai-day-title class="mt-1 w-full rounded-lg border-slate-300 text-sm">
                                </label>
                                <label class="text-sm font-semibold text-slate-700 sm:col-span-2">الوصف
                                    <textarea name="days[{{ $day->id }}][description]" rows="3"
                                        data-ai-day-description class="mt-1 w-full rounded-lg border-slate-300 text-sm">{{ old('days.' . $day->id . '.description', $day->description) }}</textarea>
                                </label>
                                <div class="sm:col-span-2" data-hourly-activities data-day-key="{{ $day->id }}">
                                    <input type="hidden" name="days[{{ $day->id }}][hourly_activities_present]" value="1">
                                    <h3 class="mb-2 text-sm font-bold text-slate-700">الأنشطة حسب الساعة</h3>
                                    <div class="space-y-3" data-hourly-activity-list>
                                        @foreach ($hourlyActivities as $activityIndex => $activity)
                                            @php($activity = is_array($activity) ? $activity : [])
                                            <div class="grid gap-3 rounded-lg bg-slate-50 p-3 sm:grid-cols-2" data-hourly-activity>
                                                <label class="text-xs font-semibold text-slate-600">الوقت المقترح
                                                    <input type="text" name="days[{{ $day->id }}][hourly_activities][{{ $activityIndex }}][time]"
                                                        value="{{ old('days.' . $day->id . '.hourly_activities.' . $activityIndex . '.time', $activity['time'] ?? '') }}"
                                                        placeholder="08:00 - 09:00" maxlength="30" required data-activity-field="time"
                                                        class="mt-1 w-full rounded-lg border-slate-300 text-sm">
                                                </label>
                                                <label class="text-xs font-semibold text-slate-600">النشاط
                                                    <input type="text" name="days[{{ $day->id }}][hourly_activities][{{ $activityIndex }}][activity]"
                                                        value="{{ old('days.' . $day->id . '.hourly_activities.' . $activityIndex . '.activity', $activity['activity'] ?? '') }}"
                                                        maxlength="255" required data-activity-field="activity"
                                                        class="mt-1 w-full rounded-lg border-slate-300 text-sm">
                                                </label>
                                                <label class="text-xs font-semibold text-slate-600 sm:col-span-2">تفاصيل النشاط
                                                    <textarea name="days[{{ $day->id }}][hourly_activities][{{ $activityIndex }}][details]"
                                                        rows="2" maxlength="2000" data-activity-field="details"
                                                        class="mt-1 w-full rounded-lg border-slate-300 text-sm">{{ old('days.' . $day->id . '.hourly_activities.' . $activityIndex . '.details', $activity['details'] ?? '') }}</textarea>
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
                    @empty
                        <p class="rounded-lg bg-slate-50 p-4 text-sm text-slate-500">لا توجد أيام مسجلة لهذه المغامرة حتى
                            الآن.</p>
                    @endforelse
                </div>
                <div class="flex flex-wrap gap-3 sm:col-span-2">
                    <button type="submit"
                        class="rounded-lg bg-brand px-5 py-2.5 text-sm font-bold text-white hover:bg-brand-dark">حفظ
                        التعديلات</button>
                    <a href="{{ route('adventure-schedules.index') }}"
                        class="rounded-lg bg-slate-100 px-5 py-2.5 text-sm font-bold text-slate-700 hover:bg-slate-200">إلغاء</a>
                </div>
            </form>
        </section>
    </main>
    @if ($adventure_schedules->adventure->days->isNotEmpty())
        @include('adventuresSchedules.partials.hourly-activity-scripts')
    @endif
</x-app-layout>

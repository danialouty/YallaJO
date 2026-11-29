<script>
    function escapeAttribute(value) {
        return String(value ?? '').replace(/[&<>"']/g, character => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;',
        })[character]);
    }

    function renumberHourlyActivities(container) {
        const list = container.querySelector('[data-hourly-activity-list]');
        const dayKey = container.dataset.dayKey;

        [...list.querySelectorAll('[data-hourly-activity]')].forEach((row, index) => {
            row.querySelectorAll('[data-activity-field]').forEach(field => {
                field.name = `days[${dayKey}][hourly_activities][${index}][${field.dataset.activityField}]`;
            });
        });
    }

    function appendHourlyActivity(container, activity = {}) {
        const list = container.querySelector('[data-hourly-activity-list]');
        const index = list.querySelectorAll('[data-hourly-activity]').length;
        const dayKey = container.dataset.dayKey;
        const row = document.createElement('div');

        row.className = 'grid gap-3 rounded-lg bg-slate-50 p-3 sm:grid-cols-2';
        row.dataset.hourlyActivity = '';
        row.innerHTML = `
            <label class="text-xs font-semibold text-slate-600">الوقت المقترح
                <input type="text" name="days[${dayKey}][hourly_activities][${index}][time]"
                    value="${escapeAttribute(activity.time)}" placeholder="08:00 - 09:00" maxlength="30" required
                    data-activity-field="time" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
            </label>
            <label class="text-xs font-semibold text-slate-600">النشاط
                <input type="text" name="days[${dayKey}][hourly_activities][${index}][activity]"
                    value="${escapeAttribute(activity.activity)}" maxlength="255" required data-activity-field="activity"
                    class="mt-1 w-full rounded-lg border-slate-300 text-sm">
            </label>
            <label class="text-xs font-semibold text-slate-600 sm:col-span-2">تفاصيل النشاط
                <textarea name="days[${dayKey}][hourly_activities][${index}][details]" rows="2" maxlength="2000"
                    data-activity-field="details" class="mt-1 w-full rounded-lg border-slate-300 text-sm">${escapeAttribute(activity.details)}</textarea>
            </label>
            <button type="button" data-remove-hourly-activity
                class="justify-self-start text-xs font-bold text-red-700 hover:text-red-900">حذف النشاط</button>
        `;

        row.querySelector('[data-remove-hourly-activity]').addEventListener('click', () => {
            row.remove();
            renumberHourlyActivities(container);
        });
        list.append(row);
    }

    document.querySelectorAll('[data-hourly-activities]').forEach(container => {
        container.querySelector('[data-add-hourly-activity]').addEventListener('click', () => {
            appendHourlyActivity(container);
        });

        container.querySelectorAll('[data-remove-hourly-activity]').forEach(button => {
            button.addEventListener('click', () => {
                button.closest('[data-hourly-activity]').remove();
                renumberHourlyActivities(container);
            });
        });
    });

    const generateButton = document.getElementById('generate-itinerary');
    const aiStatus = document.getElementById('ai-status');

    generateButton.addEventListener('click', async () => {
        generateButton.disabled = true;
        aiStatus.textContent = 'يتم إعداد اقتراح البرنامج والأنشطة لكل ساعة...';

        try {
            const response = await fetch(generateButton.dataset.endpoint, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('input[name="_token"]').value,
                },
            });
            const result = await response.json();
            if (!response.ok) throw new Error(result.message || 'تعذر توليد البرنامج.');

            const rows = [...document.querySelectorAll('#day-rows [data-day-row]')];
            if (!Array.isArray(result.days) || result.days.length !== rows.length
                || result.days.some(day => !Array.isArray(day.hourly_activities) || day.hourly_activities.length === 0)) {
                throw new Error('تعذر إعداد تفاصيل الأنشطة لكل يوم.');
            }

            rows.forEach((row, index) => {
                const day = result.days[index];
                row.querySelector('[data-ai-day-title]').value = day.title;
                row.querySelector('[data-ai-day-description]').value = day.description;

                const container = row.querySelector('[data-hourly-activities]');
                const list = container.querySelector('[data-hourly-activity-list]');
                list.replaceChildren();
                day.hourly_activities.forEach(activity => appendHourlyActivity(container, activity));
            });
            aiStatus.textContent = 'تم إعداد البرنامج المقترح. راجع الأوقات والأنشطة قبل حفظها.';
        } catch (error) {
            aiStatus.textContent = error.message;
        } finally {
            generateButton.disabled = false;
        }
    });
</script>

<?php

namespace App\Services;

use App\Models\Adventure;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use UnexpectedValueException;

class OllamaAdventureDayGenerator
{
    /**
     * Generate an Arabic itinerary using only the saved adventure details.
     *
     * @return array<int, array{
     *     title: string,
     *     description: string,
     *     hourly_activities: array<int, array{time: string, activity: string, details: string}>
     * }>
     */
    public function generate(
        Adventure $adventure,
        int $dayCount,
        ?string $startsAt = null,
        ?string $endsAt = null
    ): array
    {
        $timeout = max(1, (int) config('ollama.timeout', 120));
        if (function_exists('set_time_limit')) {
            set_time_limit($timeout + 15);
        }

        $response = Http::acceptJson()
            ->connectTimeout(5)
            ->timeout($timeout)
            ->post(rtrim(config('ollama.url'), '/') . '/api/chat', [
                'model' => config('ollama.model'),
                'stream' => false,
                'format' => [
                    'type' => 'object',
                    'properties' => [
                        'days' => [
                            'type' => 'array',
                            'minItems' => $dayCount,
                            'maxItems' => $dayCount,
                            'items' => [
                                'type' => 'object',
                                'properties' => [
                                    'title' => ['type' => 'string'],
                                    'description' => ['type' => 'string'],
                                    'hourly_activities' => [
                                        'type' => 'array',
                                        'minItems' => 1,
                                        'maxItems' => 24,
                                        'items' => [
                                            'type' => 'object',
                                            'properties' => [
                                                'time' => ['type' => 'string'],
                                                'activity' => ['type' => 'string'],
                                                'details' => ['type' => 'string'],
                                            ],
                                            'required' => ['time', 'activity', 'details'],
                                            'additionalProperties' => false,
                                        ],
                                    ],
                                ],
                                'required' => ['title', 'description', 'hourly_activities'],
                                'additionalProperties' => false,
                            ],
                        ],
                    ],
                    'required' => ['days'],
                    'additionalProperties' => false,
                ],
                'messages' => [
                    [
                        'role' => 'system',
                        'content' => 'أنت مساعد لتخطيط برامج المغامرات في الأردن. أعد برنامجاً واقعياً باللغة العربية اعتماداً حصراً على بيانات المغامرة والموعد المقدمة. أعد JSON فقط بالشكل {"days":[{"title":"...","description":"...","hourly_activities":[{"time":"08:00 - 09:00","activity":"...","details":"..."}]}]}. يجب أن يحتوي days على العدد المطلوب تماماً، وأن يحتوي كل يوم على نشاط واحد على الأقل لكل ساعة نشاط. كل عنصر في hourly_activities يمثل فترة ساعة واحدة، وtime بصيغة 24 ساعة HH:00 - HH:00. وزّع الأنشطة على أوقات الموعد قدر الإمكان، واترك فترات الراحة والنوم ولا تضع أنشطة خارج الموعد. الأوقات والأنشطة اقتراحات يراجعها المنظّم قبل الحفظ. لا تخترع معلومات عن الطقس أو الخدمات أو التصاريح، واجعل كل نشاط وتفاصيله متوافقين مع بيانات المغامرة.',
                    ],
                    [
                        'role' => 'user',
                        'content' => json_encode([
                            'adventure' => $adventure->only([
                                'title',
                                'description',
                                'category',
                                'location',
                                'difficulty_level',
                                'duration_hours',
                                'requirements',
                            ]),
                            'schedule' => [
                                'starts_at' => $startsAt,
                                'ends_at' => $endsAt,
                            ],
                            'day_count' => $dayCount,
                        ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                    ],
                ],
            ]);

        $response->throw();

        $content = $response->json('message.content');
        if (! is_string($content) || trim($content) === '') {
            throw new UnexpectedValueException('Ollama returned an empty response.');
        }

        $result = json_decode($content, true, 512, JSON_THROW_ON_ERROR);
        $days = $result['days'] ?? null;

        if (! is_array($days) || count($days) !== $dayCount) {
            throw new UnexpectedValueException('Ollama returned an unexpected number of days.');
        }

        return array_values(array_map(function ($day) {
            if (! is_array($day)
                || ! is_string($day['title'] ?? null)
                || ! is_string($day['description'] ?? null)
                || ! is_array($day['hourly_activities'] ?? null)
                || count($day['hourly_activities']) === 0
                || count($day['hourly_activities']) > 24) {
                throw new UnexpectedValueException('Ollama returned an invalid day.');
            }

            $title = Str::limit(trim($day['title']), 255, '');
            $description = trim($day['description']);

            if ($title === '' || $description === '') {
                throw new UnexpectedValueException('Ollama returned an incomplete day.');
            }

            $hourlyActivities = array_values(array_map(function ($activity) {
                if (! is_array($activity)
                    || ! is_string($activity['time'] ?? null)
                    || ! is_string($activity['activity'] ?? null)
                    || ! is_string($activity['details'] ?? null)) {
                    throw new UnexpectedValueException('Ollama returned an invalid hourly activity.');
                }

                $time = $this->normalizeTimeRange($activity['time']);
                $name = trim($activity['activity']);
                $details = trim($activity['details']);

                if ($name === '' || $details === '') {
                    throw new UnexpectedValueException('Ollama returned an incomplete hourly activity.');
                }

                return [
                    'time' => $time,
                    'activity' => Str::limit($name, 255, ''),
                    'details' => Str::limit($details, 2000, ''),
                ];
            }, $day['hourly_activities']));

            return [
                'title' => $title,
                'description' => $description,
                'hourly_activities' => $hourlyActivities,
            ];
        }, $days));
    }

    private function normalizeTimeRange(string $time): string
    {
        $time = strtr(trim($time), [
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            '–' => '-', '—' => '-', '−' => '-',
        ]);
        $time = preg_replace('/\s*-\s*/u', ' - ', $time) ?? $time;

        if (! preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d - (?:(?:[01]\d|2[0-3]):[0-5]\d|24:00)$/', $time)) {
            throw new UnexpectedValueException('Ollama returned an invalid hourly time range.');
        }

        return $time;
    }
}

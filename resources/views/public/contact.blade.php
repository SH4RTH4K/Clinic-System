@extends('layouts.public')

@section('content')
    @php
        $isBn = app()->getLocale() === 'bn';
        $normalizedSchedule = $settings?->normalizedVisitingHoursSchedule() ?? ['mode' => 'no_hours', 'days' => []];
        $hoursMode = $normalizedSchedule['mode'];
        $hoursDays = $normalizedSchedule['days'];
        $customHoursText = trim((string) ($settings->visiting_hours ?? ''));
        $dayNames = [
            'Saturday' => ['en' => 'Saturday', 'bn' => 'শনিবার'],
            'Sunday' => ['en' => 'Sunday', 'bn' => 'রবিবার'],
            'Monday' => ['en' => 'Monday', 'bn' => 'সোমবার'],
            'Tuesday' => ['en' => 'Tuesday', 'bn' => 'মঙ্গলবার'],
            'Wednesday' => ['en' => 'Wednesday', 'bn' => 'বুধবার'],
            'Thursday' => ['en' => 'Thursday', 'bn' => 'বৃহস্পতিবার'],
            'Friday' => ['en' => 'Friday', 'bn' => 'শুক্রবার'],
        ];
    @endphp

    <div class="mx-auto max-w-5xl">
        <h1 class="mb-6 text-3xl font-bold text-gray-800">{{ $isBn ? 'যোগাযোগ' : 'Contact Us' }}</h1>

        <div class="grid gap-8 md:grid-cols-2">
            <section class="rounded-lg bg-white p-6 shadow-sm" aria-labelledby="contact-details-heading">
                <h2 id="contact-details-heading" class="mb-4 text-xl font-bold">{{ $isBn ? 'যোগাযোগের তথ্য' : 'Get in Touch' }}</h2>

                <p class="mb-3 text-gray-600">
                    <strong>{{ $isBn ? 'ঠিকানা:' : 'Address:' }}</strong>
                    {{ filled($settings->address ?? null) ? $settings->address : '123 Healing Street, Wellness City' }}
                </p>
                <p class="mb-3 text-gray-600">
                    <strong>{{ $isBn ? 'ফোন:' : 'Phone:' }}</strong>
                    @if(!empty($settings->phone))
                        <a class="text-primary-700 hover:underline" href="tel:{{ $settings->phone }}">{{ $settings->phone }}</a>
                    @else
                        (123) 456-7890
                    @endif
                </p>

                <h3 class="mb-3 mt-6 font-bold text-gray-900">{{ $isBn ? 'সাক্ষাতের সময়সূচি' : 'Visiting Hours' }}</h3>

                @if($customHoursText !== '')
                    <p class="mb-3 whitespace-pre-line text-sm font-medium text-gray-700">{{ $customHoursText }}</p>
                @endif

                @if($hoursMode === 'always_open')
                    <span class="inline-flex items-center rounded-full bg-green-100 px-3.5 py-1.5 text-xs font-bold text-green-800">
                        {{ $isBn ? 'সর্বদা খোলা (২৪ ঘণ্টা)' : 'Always Open (24/7)' }}
                    </span>
                @elseif($hoursMode === 'permanently_closed')
                    <span class="inline-flex items-center rounded-full bg-red-100 px-3.5 py-1.5 text-xs font-bold text-red-800">
                        {{ $isBn ? 'স্থায়ীভাবে বন্ধ' : 'Permanently Closed' }}
                    </span>
                @elseif($hoursMode === 'temporarily_closed')
                    <span class="inline-flex items-center rounded-full bg-yellow-100 px-3.5 py-1.5 text-xs font-bold text-yellow-800">
                        {{ $isBn ? 'সাময়িকভাবে বন্ধ' : 'Temporarily Closed' }}
                    </span>
                @elseif($hoursMode === 'selected_hours')
                    <div class="overflow-hidden rounded-lg border border-gray-200">
                        <table class="w-full text-sm">
                            <tbody class="divide-y divide-gray-100 bg-white">
                                @foreach($dayNames as $dayKey => $labels)
                                    @php
                                        $validSlots = $hoursDays[$dayKey] ?? [];
                                    @endphp
                                    <tr class="{{ count($validSlots) === 0 ? 'bg-red-50/50' : '' }}">
                                        <td class="px-3 py-2 font-semibold text-gray-900">
                                            {{ $isBn ? $labels['bn'] : $labels['en'] }}
                                        </td>
                                        @if(count($validSlots) > 0)
                                            <td class="px-3 py-2 text-right text-gray-700">
                                                @foreach($validSlots as $slot)
                                                    <div>
                                                        {{ \Carbon\Carbon::parse($slot['from'])->format('g:i A') }}
                                                        <span class="mx-1 text-gray-400">-</span>
                                                        {{ \Carbon\Carbon::parse($slot['to'])->format('g:i A') }}
                                                    </div>
                                                @endforeach
                                            </td>
                                        @else
                                            <td class="px-3 py-2 text-right font-semibold text-red-600">
                                                {{ $isBn ? 'বন্ধ' : 'Closed' }}
                                            </td>
                                        @endif
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @elseif($customHoursText === '')
                    <p class="text-sm text-gray-500">
                        {{ $isBn ? 'চেম্বারের সময়সূচি এখনো প্রকাশিত হয়নি। অনুগ্রহ করে ফোনে যোগাযোগ করুন।' : 'Chamber hours have not been published yet. Please call the clinic to confirm timings.' }}
                    </p>
                @endif
            </section>

            <section class="flex flex-col items-start justify-center rounded-lg bg-white p-6 shadow-sm" aria-labelledby="appointment-link-heading">
                <h2 id="appointment-link-heading" class="text-xl font-bold">{{ $isBn ? 'অ্যাপয়েন্টমেন্ট প্রয়োজন?' : 'Need an appointment?' }}</h2>
                <p class="mb-5 mt-2 text-gray-600">
                    {{ $isBn ? 'আপনার পছন্দের তারিখ ও সময়সহ অ্যাপয়েন্টমেন্ট অনুরোধ পাঠান। চেম্বার থেকে যোগাযোগ করে সময় নিশ্চিত করা হবে।' : 'Send a scheduling request with your preferred date and time. The clinic will contact you to confirm availability.' }}
                </p>
                <a href="{{ route('appointment.request.form') }}"
                   class="inline-flex items-center rounded-lg bg-primary-600 px-5 py-3 font-semibold text-white transition hover:bg-primary-700 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2">
                    {{ $isBn ? 'অ্যাপয়েন্টমেন্ট অনুরোধ করুন' : 'Request an Appointment' }}
                </a>
            </section>
        </div>
    </div>
@endsection

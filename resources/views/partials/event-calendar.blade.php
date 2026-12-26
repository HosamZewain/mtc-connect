@php
    $starts = \Carbon\Carbon::parse($event->starts);
    $ends = \Carbon\Carbon::parse($event->ends);
    $file = url('/events/'.$event->id.'/calendar.ics');
    // Calendar links carry the text in the URL, so shorten it and point to the full page.
    $summary = Str::limit(trim($event->description), 300)."\n\nصفحة اللقاء: ".url('/events/'.$event->id);
    $labels = ['label.addtocalendar' => 'أضف للتقويم', 'close' => 'إغلاق', 'cancel' => 'إلغاء'];
@endphp
@push('scripts')
<script src="/assets/add-to-calendar/atcb.min.js?v=3.7.1" defer></script>
@endpush
{{-- The widget accepts only HTTPS files. On local HTTP it builds the file in the browser. --}}
<add-to-calendar-button
    name="{{ $event->title }}" description="{{ $summary }}" location="{{ $event->place }}"
    startDate="{{ $starts->format('Y-m-d') }}" startTime="{{ $starts->format('H:i') }}"
    endDate="{{ $ends->format('Y-m-d') }}" endTime="{{ $ends->format('H:i') }}" timeZone="{{ config('app.timezone') }}"
    options="'Google','Apple','Outlook.com','iCal'" iCalFileName="dtc-meetup-{{ $event->id }}"
    @if(str_starts_with($file, 'https://')) icsFile="{{ $file }}" @endif
    language="ar" customLabels="{{ json_encode($labels, JSON_UNESCAPED_UNICODE) }}"
    lightMode="light" listStyle="dropdown" trigger="click" hideBranding hideRichData
    styleLight="--font:inherit;--btn-background:var(--soft);--btn-text:var(--blue);--btn-hover-background:var(--soft);--btn-hover-text:var(--blue);--btn-border:transparent;--btn-shadow:none;"
></add-to-calendar-button>
<noscript><a class="btn soft" href="/events/{{ $event->id }}/calendar.ics">{{ mtcIcon('calendar-days') }} أضف للتقويم</a></noscript>

@props(['assignment'])

@php($room = $assignment->bed->room)

<p class="student-portal-value mb-2">{{ $room->dormitory->name }} · Room {{ $room->number }} · {{ $assignment->bed->label }}</p>
<p class="small text-secondary">{{ $room->capacity }}-person room</p>

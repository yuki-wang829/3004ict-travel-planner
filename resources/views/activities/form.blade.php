@php
    $formKey = $activity ? 'activity-'.$activity->id : 'activity-new';
    $restore = old('_form') === $formKey;
@endphp
<input type="hidden" name="_form" value="{{ $formKey }}">
<div class="grid sm:grid-cols-2 gap-4">
<label>Activity title *<input name="title" class="field" required maxlength="150" value="{{ $restore ? old('title') : $activity?->title }}">
</label>
<label>Date *<input type="date" name="activity_date" class="field" required min="{{ $trip->start_date->format('Y-m-d') }}" max="{{ $trip->end_date->format('Y-m-d') }}" value="{{ $restore ? old('activity_date') : $activity?->activity_date?->format('Y-m-d') }}">
</label>
<label>Time<input type="time" name="activity_time" class="field" value="{{ $restore ? old('activity_time') : ($activity?->activity_time ? substr($activity->activity_time,0,5) : '') }}">
</label>
<label>Location<input name="location" class="field" maxlength="200" value="{{ $restore ? old('location') : $activity?->location }}">
</label>
<label class="sm:col-span-2">Activity notes<textarea class="field" name="notes" maxlength="2000" rows="2">{{ $restore ? old('notes') : $activity?->notes }}</textarea>
</label>
<label class="flex gap-2 items-center">
<input type="hidden" name="is_completed" value="0">
<input type="checkbox" name="is_completed" value="1" @checked($restore ? old('is_completed') : $activity?->is_completed)> Completed</label>
</div>
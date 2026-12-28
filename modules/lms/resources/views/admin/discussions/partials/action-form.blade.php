<form method="POST" action="{{ route('admin.lms.discussions.update') }}" class="inline">
    @csrf
    @method('PUT')
    <input type="hidden" name="target_type" value="{{ $type }}">
    <input type="hidden" name="target_id" value="{{ $id }}">
    <input type="hidden" name="action" value="{{ $action }}">
    <x-ui.button type="submit" variant="{{ $variant ?? 'secondary' }}" size="xs">{{ $label }}</x-ui.button>
</form>

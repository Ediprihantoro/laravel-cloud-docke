@csrf

<label for="title">Judul</label>
<input id="title" name="title" type="text" maxlength="150" required
       value="{{ old('title', $note->title) }}">
@error('title')
    <div class="error">{{ $message }}</div>
@enderror

<label for="content">Isi catatan</label>
<textarea id="content" name="content" rows="8" maxlength="5000">{{ old('content', $note->content) }}</textarea>
@error('content')
    <div class="error">{{ $message }}</div>
@enderror

<div class="form-actions">
    <button type="submit" class="btn">{{ $submit }}</button>
    <a class="link" href="{{ route('notes.index') }}">Batal</a>
</div>

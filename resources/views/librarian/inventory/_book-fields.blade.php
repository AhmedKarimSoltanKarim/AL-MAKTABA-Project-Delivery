<div class="row g-3">
    <div class="col-md-8">
        <label class="form-label">{{ __('Title') }}</label>
        <input type="text" name="title" class="form-control" required maxlength="255">
    </div>
    <div class="col-md-4">
        <label class="form-label">{{ __('ISBN') }}</label>
        <input type="text" name="isbn" class="form-control" dir="ltr" required maxlength="17" placeholder="{{ __('ISBN-10 or ISBN-13') }}">
    </div>
    <div class="col-md-6">
        <label class="form-label">{{ __('Author') }}</label>
        <select name="author_id" class="form-select" required>
            <option value="">{{ __('Select author…') }}</option>
            @foreach ($authors as $author)
                <option value="{{ $author->id }}">{{ $author->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-6">
        <label class="form-label">{{ __('Category') }}</label>
        <select name="category_id" class="form-select" required>
            <option value="">{{ __('Select category…') }}</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}">{{ __($category->name) }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-6">
        <label class="form-label">{{ __('Publisher') }}</label>
        <input type="text" name="publisher" class="form-control" maxlength="150">
    </div>
    <div class="col-md-3">
        <label class="form-label">{{ __('Year') }}</label>
        <input type="number" name="publication_year" class="form-control" min="1000" max="{{ date('Y') + 1 }}">
    </div>
    <div class="col-md-3">
        <label class="form-label">{{ __('Language') }}</label>
        <input type="text" name="language" class="form-control" value="English" required maxlength="40">
    </div>
    <div class="col-md-6">
        <label class="form-label">{{ __('Shelf location') }}</label>
        <input type="text" name="shelf_location" class="form-control" maxlength="40" placeholder="CS-04">
    </div>
    <div class="col-md-6">
        <label class="form-label">{{ __('Total copies') }}</label>
        <input type="number" name="total_copies" class="form-control" min="1" max="10000" value="1" required>
    </div>
    <div class="col-12">
        <label class="form-label">{{ __('Cover image URL') }} <span class="text-body-secondary">({{ __('optional') }})</span></label>
        <input type="url" name="cover_url" class="form-control" dir="ltr" maxlength="500" placeholder="https://covers.openlibrary.org/b/isbn/9780132350884-L.jpg">
    </div>
    <div class="col-12">
        <label class="form-label">{{ __('Description') }}</label>
        <textarea name="description" class="form-control" rows="3" maxlength="5000"></textarea>
    </div>
</div>

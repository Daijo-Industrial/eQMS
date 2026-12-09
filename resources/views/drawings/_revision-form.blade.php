<form action="{{ route('drawings.revisions.store', $drawing) }}" method="POST" enctype="multipart/form-data" class="space-y-4">
    @csrf
    
    <x-input 
        id="revision" 
        name="revision" 
        label="Revision Number (e.g. B.1)" 
        value="{{ old('revision') }}" 
        :error="$errors->first('revision')"
        required 
    />
    
    <x-textarea 
        id="changes" 
        name="changes" 
        label="Change Description / Reason" 
        rows="3" 
        :error="$errors->first('changes')"
        required
    >{{ old('changes') }}</x-textarea>
    
    <div>
        <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Drawing File (PDF, DWG, DXF)</label>
        <input 
            type="file" 
            name="file" 
            required 
            class="block w-full text-sm text-slate-500 dark:text-slate-400
                file:mr-4 file:py-2 file:px-4
                file:rounded-lg file:border-0
                file:text-sm file:font-semibold
                file:bg-blue-600 file:text-white
                hover:file:bg-blue-500
                cursor-pointer" 
        />
        @error('file')
            <p class="text-sm text-rose-600 dark:text-rose-400 mt-1">{{ $message }}</p>
        @enderror
    </div>
    
    <div class="mt-6 flex justify-end space-x-3">
        <x-button type="button" variant="secondary" x-data x-on:click="$dispatch('close-modal', 'add-revision')">Cancel</x-button>
        <x-button type="submit" variant="primary">Upload Revision</x-button>
    </div>
</form>

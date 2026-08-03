<form action="#" method="POST" enctype="multipart/form-data" class="space-y-4">
    @csrf
    <x-input id="revision" name="revision" label="Revision Number" required />
    <x-textarea id="description" name="description" label="Change Description" rows="3" required></x-textarea>
    
    <div>
        <label class="block text-sm font-medium text-slate-300 mb-1">Drawing File (PDF)</label>
        <input type="file" name="file" class="block w-full text-sm text-slate-400
            file:mr-4 file:py-2 file:px-4
            file:rounded-lg file:border-0
            file:text-sm file:font-semibold
            file:bg-blue-600 file:text-white
            hover:file:bg-blue-500
            cursor-pointer" />
    </div>
    
    <div class="mt-6 flex justify-end space-x-3">
        <x-button type="button" variant="secondary" x-data x-on:click="$dispatch('close-modal', 'add-revision')">Cancel</x-button>
        <x-button type="submit" variant="primary">Upload Revision</x-button>
    </div>
</form>

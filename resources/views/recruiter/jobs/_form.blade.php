<div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6 space-y-4">
    <div>
        <label class="block text-sm font-medium mb-1.5">Titre du poste <span class="text-red-500">*</span></label>
        <input type="text" name="title" value="{{ old('title', $job->title ?? '') }}" required
               class="w-full px-4 py-2.5 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 focus:ring-2 focus:ring-indigo-500 outline-none">
    </div>

    <div class="grid grid-cols-2 gap-4">
        <div>
            <label class="block text-sm font-medium mb-1.5">Type de contrat</label>
            <select name="contract_type" class="w-full px-4 py-2.5 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 focus:ring-2 focus:ring-indigo-500 outline-none">
                @foreach(['cdi' => 'CDI', 'cdd' => 'CDD', 'freelance' => 'Freelance', 'stage' => 'Stage', 'alternance' => 'Alternance'] as $v => $l)
                    <option value="{{ $v }}" {{ old('contract_type', $job->contract_type ?? '') === $v ? 'selected' : '' }}>{{ $l }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-sm font-medium mb-1.5">Ville</label>
            <input type="text" name="city" value="{{ old('city', $job->city ?? '') }}"
                   class="w-full px-4 py-2.5 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 focus:ring-2 focus:ring-indigo-500 outline-none">
        </div>
    </div>

    <div>
        <label class="block text-sm font-medium mb-1.5">Description <span class="text-red-500">*</span></label>
        <textarea name="description" rows="6" required
                  class="w-full px-4 py-2.5 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 focus:ring-2 focus:ring-indigo-500 outline-none resize-none">{{ old('description', $job->description ?? '') }}</textarea>
    </div>

    <div class="grid grid-cols-2 gap-4">
        <div>
            <label class="block text-sm font-medium mb-1.5">Salaire min (MAD)</label>
            <input type="number" name="salary_min" value="{{ old('salary_min', $job->salary_min ?? '') }}"
                   class="w-full px-4 py-2.5 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 focus:ring-2 focus:ring-indigo-500 outline-none">
        </div>
        <div>
            <label class="block text-sm font-medium mb-1.5">Salaire max (MAD)</label>
            <input type="number" name="salary_max" value="{{ old('salary_max', $job->salary_max ?? '') }}"
                   class="w-full px-4 py-2.5 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 focus:ring-2 focus:ring-indigo-500 outline-none">
        </div>
    </div>

    <div class="flex gap-4">
        <label class="flex items-center gap-2 text-sm cursor-pointer">
            <input type="checkbox" name="remote" value="1" {{ old('remote', $job->remote ?? false) ? 'checked' : '' }} class="rounded border-gray-300 text-indigo-600">
            Télétravail possible
        </label>
        <label class="flex items-center gap-2 text-sm cursor-pointer">
            <input type="checkbox" name="salary_visible" value="1" {{ old('salary_visible', $job->salary_visible ?? false) ? 'checked' : '' }} class="rounded border-gray-300 text-indigo-600">
            Afficher le salaire
        </label>
        <label class="flex items-center gap-2 text-sm cursor-pointer">
            <input type="checkbox" name="is_urgent" value="1" {{ old('is_urgent', $job->is_urgent ?? false) ? 'checked' : '' }} class="rounded border-gray-300 text-indigo-600">
            Urgent
        </label>
    </div>
</div>

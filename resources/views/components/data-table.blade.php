@props(['headers' => []])

<div class="overflow-x-auto rounded-xl border border-slate-700/50 bg-slate-800/50 backdrop-blur-sm">
    <table class="w-full text-left text-sm text-slate-300">
        <thead class="bg-slate-900/50 text-xs uppercase text-slate-400 border-b border-slate-700/50">
            <tr>
                @foreach($headers as $header)
                    <th scope="col" class="px-6 py-4 font-semibold">{{ $header }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-700/50">
            {{ $slot }}
        </tbody>
    </table>
</div>

<x-layouts.backend-layout :breadcrumbs="$breadcrumbs">
    <div class="flex flex-col gap-4">
        <x-card>
            <form method="GET" action="{{ route($reportRoute) }}" class="flex flex-wrap items-end gap-2">
                @if ($report_view === 'ledger')
                    <div class="w-full sm:w-72">
                        <label class="form-label" for="r-account">{{ bi('Account') }}</label>
                        <select id="r-account" name="account" class="form-control">
                            @foreach ($accounts as $a)
                                <option value="{{ $a->id }}" @selected($account?->id === $a->id)>{{ $a->code }} — {{ $a->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                @isset($from)
                    <div>
                        <label class="form-label" for="r-from">{{ bi('From') }}</label>
                        <input id="r-from" type="date" name="from" value="{{ $from }}" class="form-control">
                    </div>
                @endisset
                <div>
                    <label class="form-label" for="r-to">{{ isset($from) ? bi('To') : bi('As of') }}</label>
                    <input id="r-to" type="date" name="to" value="{{ $to }}" class="form-control">
                </div>
                @if (array_key_exists('fundId', get_defined_vars()))
                    <div>
                        <label class="form-label" for="r-fund">{{ bi('Fund') }}</label>
                        <select id="r-fund" name="fund" class="form-control">
                            <option value="">{{ bi('All funds') }}</option>
                            @foreach ($fundOptions as $f)
                                <option value="{{ $f->id }}" @selected($fundId === $f->id)>{{ $f->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <button type="submit" class="btn btn-primary">{{ bi('Show') }}</button>
                <a target="_blank" rel="noopener" class="btn btn-default" href="{{ route($reportRoute, request()->query() + ['print' => 1]) }}">
                    <iconify-icon icon="lucide:printer" width="16" aria-hidden="true"></iconify-icon>{{ bi('Print') }}
                </a>
            </form>
        </x-card>

        <x-card>
            <div class="overflow-x-auto">
                @include('schoolmanagement::pages.accounts.reports.partials.' . $report_view)
            </div>
        </x-card>
    </div>
</x-layouts.backend-layout>

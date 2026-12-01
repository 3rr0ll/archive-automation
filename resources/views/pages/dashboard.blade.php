@extends('layouts.app')

@section('content')
<div x-data="dashboardOverview(
    @js($initialDeployments ?? []),
    @js($servers ?? []),
    {{ (int) config('archive.max_upload_kb') * 1024 }},
    {{ (int) config('archive.chunk_upload_kb') * 1024 }},
    {{ (int) ($initialTotal ?? 0) }},
    @js($initialQueue ?? []),
    @js($initialFailed ?? [])
)">
    <!-- Slide-over Drawer for New Deployment (fixed overlay, outside flow) -->
    <x-dashboard.drawer />

    <!-- Skeleton Loading State -->
    <div x-show="isLoading">
        <x-skeleton.dashboard-skeleton />
    </div>

    <!-- Main Content -->
    <div x-show="!isLoading" x-cloak class="space-y-8">
        <!-- Top Search & Actions Bar -->
        <x-dashboard.search-bar />

        <!-- Main Layout -->
        <div class="flex flex-col lg:flex-row gap-8 items-start">
            <!-- Left Column: Queue & Failed Domains -->
            <div class="w-full lg:w-72 xl:w-80 shrink-0 space-y-8">
                <x-dashboard.queue />
                <x-dashboard.failed-domains />
            </div>

            <!-- Right Column: Domains (Successful) -->
            <x-dashboard.domain-list />
        </div>
    </div>
</div>
@endsection

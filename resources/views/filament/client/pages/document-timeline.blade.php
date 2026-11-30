<x-filament-panels::page>
    @php
        $displayTimeline = $statusTimeline;
        $isRequestTimeline = $requestRecord !== null;
        $currentStatusKey = $isRequestTimeline
            ? (string) $requestRecord->status
            : (string) $documentRecord->status;

        $stageDefinitions = $isRequestTimeline
            ? [
                ['status' => 'pending', 'label' => 'Pending', 'color' => '#d97706'],
                ['status' => 'for_release', 'label' => 'Accepted', 'color' => '#2563eb'],
                ['status' => 'ready_for_pickup', 'label' => 'Ready for Pickup', 'color' => '#7c3aed'],
                ['status' => 'completed', 'label' => 'Completed', 'color' => '#16a34a'],
            ]
            : [
                ['status' => 'pending', 'label' => 'Pending', 'color' => '#d97706'],
                ['status' => 'in_progress', 'label' => 'In Progress', 'color' => '#2563eb'],
                ['status' => 'outgoing', 'label' => 'Outgoing', 'color' => '#7c3aed'],
                ['status' => 'returned', 'label' => 'Returned', 'color' => '#ea580c'],
                ['status' => 'completed', 'label' => 'Completed', 'color' => '#16a34a'],
            ];

        $currentStageIndex = $isRequestTimeline
            ? match ($currentStatusKey) {
                'pending' => 0,
                'for_release' => 1,
                'ready_for_pickup' => 2,
                'completed' => 3,
                default => 0,
            }
            : match ($currentStatusKey) {
                'pending' => 0,
                'in_progress' => 1,
                'outgoing' => 2,
                'returned' => 3,
                'completed', 'archived' => 4,
                default => 0,
            };

        $isRejected = $currentStatusKey === 'rejected';
        $stageUpdates = [];
        $stageStatuses = array_column($stageDefinitions, 'status');

        foreach ($displayTimeline as $update) {
            $updateStatus = (string) ($update['status'] ?? '');
            $updateTitle = (string) ($update['title'] ?? '');

            if (! $isRequestTimeline && str_starts_with($updateTitle, 'Returned')) {
                $updateStatus = 'returned';
            } elseif ($updateStatus === 'archived') {
                $updateStatus = 'completed';
            }

            if (in_array($updateStatus, $stageStatuses, true)
                && ! array_key_exists($updateStatus, $stageUpdates)) {
                $stageUpdates[$updateStatus] = $update;
            }
        }

        $currentStatus = match ($currentStatusKey) {
            'pending' => ['label' => 'Pending', 'color' => '#d97706'],
            'in_progress' => ['label' => 'In Progress', 'color' => '#2563eb'],
            'for_release' => ['label' => 'Accepted', 'color' => '#2563eb'],
            'outgoing' => ['label' => 'Outgoing', 'color' => '#7c3aed'],
            'ready_for_pickup' => ['label' => 'Ready for Pickup', 'color' => '#7c3aed'],
            'returned' => ['label' => 'Returned', 'color' => '#ea580c'],
            'completed' => ['label' => 'Completed', 'color' => '#16a34a'],
            'rejected' => ['label' => 'Rejected', 'color' => '#dc2626'],
            'archived' => ['label' => 'Archived', 'color' => '#64748b'],
            default => [
                'label' => ucfirst(str_replace('_', ' ', $currentStatusKey)),
                'color' => '#64748b',
            ],
        };
    @endphp

    <div class="mx-auto flex w-full max-w-6xl flex-col gap-5 pb-8">
        <header class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div class="flex min-w-0 items-start gap-3">
                <a
                    href="{{ \App\Filament\Client\Pages\Documents::getUrl(['tab' => $returnTab]) }}"
                    class="mt-0.5 inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-gray-200 bg-white text-gray-600 shadow-sm transition hover:border-indigo-200 hover:bg-indigo-50 hover:text-indigo-600 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 dark:hover:border-indigo-800 dark:hover:bg-indigo-950/40 dark:hover:text-indigo-300 dark:focus:ring-offset-gray-900"
                    title="Back to Documents"
                    aria-label="Back to Documents"
                >
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
                    </svg>
                </a>

                <div class="min-w-0">
                    <h1 class="text-2xl font-bold tracking-tight text-gray-950 dark:text-white sm:text-3xl">
                        Track Your Document
                    </h1>
                    <p class="mt-1 truncate text-sm text-gray-500 dark:text-gray-400">
                        Tracking No. {{ $documentRecord->lao_number ?: 'Not assigned' }}
                        <span class="mx-1" aria-hidden="true">&middot;</span>
                        {{ $documentRecord->particulars ?: ($documentRecord->document_type_label ?? 'Document') }}
                    </p>
                </div>
            </div>

            <span
                class="document-timeline-status-pill inline-flex shrink-0 items-center gap-2 self-start rounded-full px-3.5 py-2 text-sm font-semibold"
                style="--status-color: {{ $currentStatus['color'] }};"
            >
                <span class="h-2 w-2 rounded-full bg-current" aria-hidden="true"></span>
                {{ $currentStatus['label'] }}
            </span>
        </header>

        <section class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-900">
            <div class="overflow-x-auto px-4 py-7 sm:px-6 sm:py-8">
                <ol
                    class="document-status-progress"
                    style="--progress-stage-count: {{ count($stageDefinitions) }};"
                    aria-label="Document progress"
                >
                    @foreach ($stageDefinitions as $index => $stage)
                        @php
                            $isCurrentStage = ! $isRejected && $index === $currentStageIndex;
                            $isCompletedStage = ! $isRejected && $index < $currentStageIndex;
                            $stageState = $isCurrentStage ? 'current' : ($isCompletedStage ? 'complete' : 'upcoming');
                            $isCompletedConnector = ! $isRejected && $index < $currentStageIndex;
                            $stageUpdate = $stageUpdates[$stage['status']] ?? null;
                        @endphp

                        <li
                            class="document-status-stage"
                            data-state="{{ $stageState }}"
                            data-connector="{{ $isCompletedConnector ? 'complete' : 'upcoming' }}"
                            style="--stage-color: {{ $stage['color'] }};"
                            @if ($isCurrentStage) aria-current="step" @endif
                        >
                            <span class="document-status-stage-marker" aria-hidden="true">
                                @if ($isCompletedStage)
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m5 12 4 4L19 6" />
                                    </svg>
                                @elseif ($isCurrentStage)
                                    <span></span>
                                @endif
                            </span>

                            <span class="mt-3 block text-sm font-semibold text-gray-900 dark:text-gray-100">
                                {{ $stage['label'] }}
                            </span>

                            <span class="mt-1 block min-h-8 text-xs leading-4 text-gray-500 dark:text-gray-400">
                                @if ($stageUpdate)
                                    {{ $stageUpdate['date'] }}
                                    <span class="block">{{ $stageUpdate['time'] }}</span>
                                @else
                                    Awaiting update
                                @endif
                            </span>
                        </li>
                    @endforeach
                </ol>
            </div>

            @if ($isRejected)
                <div class="mx-5 mb-5 flex flex-col gap-3 rounded-xl border border-red-200 bg-red-50 p-4 sm:mx-6 sm:mb-6 sm:flex-row sm:items-center sm:justify-between dark:border-red-900/60 dark:bg-red-950/30">
                    <div>
                        <h2 class="text-sm font-semibold text-red-800 dark:text-red-200">
                            {{ $isRequestTimeline ? 'Request rejected' : 'Document rejected' }}
                        </h2>
                        <p class="mt-1 text-sm text-red-700 dark:text-red-300">
                            Review the latest history entry for more details.
                        </p>
                    </div>

                    @unless ($isRequestTimeline)
                        <a
                            href="{{ \App\Filament\Client\Pages\Upload::getUrl() }}"
                            class="inline-flex shrink-0 items-center justify-center rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2 dark:bg-red-500 dark:hover:bg-red-400 dark:focus:ring-offset-gray-900"
                        >
                            Resubmit Document
                        </a>
                    @endunless
                </div>
            @endif
        </section>

        <section class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-900">
            <div class="border-b border-gray-200 px-5 py-5 dark:border-gray-700 sm:px-6">
                <h2 class="text-lg font-bold text-gray-950 dark:text-white">Document history</h2>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    Latest updates from the Legal Affairs Office appear first.
                </p>
            </div>

            <div class="px-5 py-6 sm:px-6 sm:py-7">
                @if ($displayTimeline !== [])
                    <div class="space-y-0">
                        @foreach ($displayTimeline as $update)
                            @php
                                $isLatest = $loop->first;
                                $isReturnedUpdate = ! $isRequestTimeline
                                    && str_starts_with((string) ($update['title'] ?? ''), 'Returned');
                                $updateColor = $isReturnedUpdate ? '#ea580c' : ($update['color'] ?? '#64748b');
                                $updateStatusLabel = $isReturnedUpdate
                                    ? 'Returned'
                                    : match ($update['status'] ?? '') {
                                        'in_progress' => 'In Progress',
                                        'for_release' => 'Accepted',
                                        'ready_for_pickup' => 'Ready for Pickup',
                                        'outgoing' => 'Outgoing',
                                        'returned' => 'Returned',
                                        'completed' => 'Completed',
                                        'rejected' => 'Rejected',
                                        'archived' => 'Archived',
                                        'action' => 'Action Taken',
                                        default => ucfirst(str_replace('_', ' ', (string) ($update['status'] ?? 'Update'))),
                                    };
                            @endphp

                            <article
                                class="relative flex gap-4 pb-7 last:pb-0"
                                wire:key="client-document-status-{{ $loop->index }}"
                            >
                                @unless ($loop->last)
                                    <span class="absolute bottom-0 left-[0.6875rem] top-6 w-px bg-gray-200 dark:bg-gray-700" aria-hidden="true"></span>
                                @endunless

                                <span
                                    class="client-status-timeline-dot relative z-10 mt-1 inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full ring-4 ring-white dark:ring-gray-900"
                                    style="--timeline-color: {{ $updateColor }};"
                                    aria-hidden="true"
                                >
                                    @if ($isLatest)
                                        <span class="h-2 w-2 rounded-full bg-current"></span>
                                    @else
                                        <svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="m5 12 4 4L19 6" />
                                        </svg>
                                    @endif
                                </span>

                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="text-xs font-semibold uppercase tracking-wide" style="color: {{ $updateColor }};">
                                            {{ $updateStatusLabel }}
                                        </span>

                                        @if ($isLatest)
                                            <span class="rounded-full bg-indigo-50 px-2 py-0.5 text-xs font-semibold text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-300">
                                                Latest
                                            </span>
                                        @endif
                                    </div>

                                    <h3 class="mt-1 text-sm font-bold text-gray-950 dark:text-gray-100 sm:text-base">
                                        {{ $update['title'] }}
                                    </h3>
                                    <p class="mt-1 text-sm leading-6 text-gray-600 dark:text-gray-300">
                                        {{ $update['description'] }}
                                    </p>
                                    <p class="mt-1.5 text-xs font-medium text-gray-500 dark:text-gray-400">
                                        {{ $update['date'] }} &middot; {{ $update['time'] }}
                                    </p>
                                </div>
                            </article>
                        @endforeach
                    </div>
                @else
                    <p class="text-sm text-gray-500 dark:text-gray-400">No status timeline available.</p>
                @endif
            </div>
        </section>
    </div>
</x-filament-panels::page>

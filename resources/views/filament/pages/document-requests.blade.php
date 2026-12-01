<x-filament-panels::page>
    @php
        $activeSection = $this->activeSection;
        $statusCounts = $this->getStatusCounts();
    @endphp

    <div
        class="admin-document-requests-page admin-document-requests-{{ $activeSection }}"
        wire:poll.5s="refreshRequests"
    >
        {{-- STATUS HEADER --}}
        <div class="mb-0 w-full overflow-x-auto border border-gray-300 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-900">
            <nav class="flex w-full min-w-[720px] items-stretch justify-start gap-2 px-3 py-2" aria-label="Document request status">
                @foreach ([
                    'pending' => ['label' => 'Pending', 'icon' => 'heroicon-o-document-text'],
                    'ready_for_pickup' => ['label' => 'Ready for Pickup', 'icon' => 'heroicon-o-clock'],
                    'completed' => ['label' => 'For Release', 'icon' => 'heroicon-o-check-circle'],
                    'rejected' => ['label' => 'Rejected', 'icon' => 'heroicon-o-x-circle'],
                ] as $section => $item)
                    <button
                        type="button"
                        wire:click="updateSection('{{ $section }}')"
                        wire:loading.attr="disabled"
                        x-on:click="window.history.replaceState({}, '', $el.dataset.sectionUrl)"
                        data-section-url="{{ \App\Filament\Pages\DocumentRequests::getUrl(['section' => $section]) }}"
                        class="group relative flex h-10 flex-none items-center justify-start gap-2 border-b-2 border-transparent px-3 text-sm font-medium whitespace-nowrap transition-colors
                            {{ $activeSection === $section
                                ? 'rounded-md bg-[#0F172A] text-white dark:bg-[#6366F1]'
                                : 'text-gray-500 hover:bg-gray-100 hover:text-gray-700 dark:text-gray-300 dark:hover:bg-gray-700 dark:hover:text-white' }}"
                        aria-current="{{ $activeSection === $section ? 'page' : 'false' }}"
                    >
                        <x-filament::icon :icon="$item['icon']" class="h-5 w-5 shrink-0" />
                        <span>{{ $item['label'] }}</span>
                        <span
                            class="ml-0.5 flex items-center justify-center rounded-full px-2 py-0.5 text-xs font-semibold {{ $activeSection === $section
                                ? 'bg-white/20 text-white'
                                : 'bg-gray-200 text-gray-600 dark:bg-gray-700 dark:text-gray-300' }}"
                        >
                            {{ $statusCounts[$section] ?? 0 }}
                        </span>
                    </button>
                @endforeach
            </nav>
        </div>

        {{-- SEARCH + FILTERS --}}
        <div class="mb-0 flex w-full flex-wrap items-center gap-3 border-x border-gray-300 bg-white px-3 py-4 shadow-sm dark:border-gray-700 dark:bg-gray-900 sm:flex-nowrap sm:justify-start">
            <div class="relative w-full sm:w-96">
                <input
                    type="text"
                    wire:model.live.debounce.400ms="search"
                    placeholder="Search Document"
                    class="h-9 w-full rounded-full border border-gray-300 bg-white pl-3 pr-9 text-xs text-gray-900 focus:border-primary-500 focus:ring-primary-500 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100 dark:placeholder:text-gray-400"
                >
                <svg class="absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-800 dark:text-gray-200" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 21l-4.35-4.35M17 11a6 6 0 1 1-12 0 6 6 0 0 1 12 0Z" />
                </svg>
            </div>

            <div class="flex items-center gap-1.5">
                <div class="relative w-full sm:w-44">
                    <select
                        wire:model.live="requestTypeFilter"
                        class="h-10 w-full appearance-none rounded-full border border-gray-300 bg-white pl-3 pr-9 text-xs font-semibold text-gray-900 focus:outline-none focus:ring-0 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100"
                    >
                        <option value="">All Request Types</option>
                        @foreach ($this->getRequestTypeFilterOptions() as $requestType)
                            <option value="{{ $requestType }}">{{ $requestType }}</option>
                        @endforeach
                    </select>
                    <svg class="pointer-events-none absolute right-2.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-gray-500 dark:text-gray-400" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M5.23 7.21a.75 1 0 1 1 1.06-1.04L10 10.832l3.71-3.938a.75 1 0 1 1 1.08 1.04l-4.25 4.5a.75 1 0 0 1-1.08 0l-4.25-4.5a.75 1 0 0 1 .02-1.06Z" clip-rule="evenodd" />
                    </svg>
                </div>

                @if ($requestTypeFilter)
                    <button
                        type="button"
                        wire:click="clearRequestTypeFilter"
                        class="flex h-10 w-10 items-center justify-center rounded-full border border-gray-300 bg-white text-gray-500 hover:bg-gray-50 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-gray-700"
                        title="Clear request type"
                        aria-label="Clear request type filter"
                    >
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                @endif
            </div>

            <div class="relative w-full sm:w-60">
                <input
                    type="date"
                    wire:model.live="dateFilter"
                    aria-label="Filter by request date"
                    class="peer h-9 w-full appearance-none rounded-full border border-gray-300 bg-white pl-9 pr-3 text-xs focus:border-primary-500 focus:text-gray-500 focus:ring-primary-500 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-200"
                >
                <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-500 dark:text-gray-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3.5" y="5" width="17" height="15.5" rx="2" />
                    <path d="M7.5 3.5v3M16.5 3.5v3M3.5 9h17" />
                </svg>
            </div>
        </div>

        {{-- FILAMENT REQUEST TABLE --}}
        {{ $this->table }}

        <style>
            .fi-page-content {
                gap: 0 !important;
            }

            .admin-document-requests-page .fi-ta {
                border-radius: 0;
                box-shadow: none;
            }

            .admin-document-requests-page .fi-ta-ctn {
                border-radius: 0;
                border: 1px solid rgb(209 213 219);
                border-color: rgb(209 213 219);
                box-shadow: 0 1px 2px 0 rgb(0 0 0 / 0.05);
            }

            .admin-document-requests-page .fi-ta-cell.fi-align-center > .fi-ta-col {
                justify-content: center;
            }

            .admin-document-requests-page .fi-ta-cell.fi-align-end > .fi-ta-col {
                justify-content: flex-end;
            }

            .admin-document-requests-page .fi-ta-cell.fi-align-start > .fi-ta-col,
            .admin-document-requests-page .fi-ta-cell.fi-align-left > .fi-ta-col {
                justify-content: flex-start;
            }

            .admin-document-requests-page .fi-ta-content {
                max-height: calc(100vh - 18rem);
                overflow: auto;
            }

            .admin-document-requests-page .fi-ta-table {
                font-size: 0.75rem;
            }

            /* Match the admin Documents table by keeping every rendered
             * request-table text element on the same 12px scale. */
            .admin-document-requests-page .fi-ta-table :where(th, td, th *, td *) {
                font-size: 0.75rem !important;
            }

            .admin-document-requests-page .fi-ta-table th {
                font-size: 0.75rem;
                font-weight: 700;
                text-transform: uppercase;
            }

            /* Keep the request details readable without pushing the action buttons off-screen. */
            @media (min-width: 64rem) {
                .admin-document-requests-page .fi-ta-content {
                    overflow-x: hidden;
                }

                .admin-document-requests-page .fi-ta-table {
                    width: 100%;
                    min-width: 0;
                    table-layout: fixed;
                }

                .admin-document-requests-page .fi-ta-table .fi-ta-header-cell-document-details,
                .admin-document-requests-page .fi-ta-table .fi-ta-cell-document-details {
                    width: 11rem !important;
                    min-width: 0 !important;
                }

                .admin-document-requests-page .fi-ta-table .fi-ta-header-cell-purpose-details,
                .admin-document-requests-page .fi-ta-table .fi-ta-cell-purpose-details {
                    width: 18rem !important;
                    min-width: 0 !important;
                }

                .admin-document-requests-page .fi-ta-table .fi-ta-header-cell-copy-type,
                .admin-document-requests-page .fi-ta-table .fi-ta-cell-copy-type {
                    width: 7rem !important;
                    min-width: 0 !important;
                }

                .admin-document-requests-page .fi-ta-table .fi-ta-header-cell-pickup-at,
                .admin-document-requests-page .fi-ta-table .fi-ta-cell-pickup-at {
                    width: 9rem !important;
                    min-width: 0 !important;
                }

                .admin-document-requests-page .fi-ta-table .fi-ta-header-cell-requested-by,
                .admin-document-requests-page .fi-ta-table .fi-ta-cell-requested-by {
                    width: 6rem !important;
                    min-width: 0 !important;
                }

                .admin-document-requests-page .fi-ta-table .fi-ta-header-cell-date-of-request,
                .admin-document-requests-page .fi-ta-table .fi-ta-cell-date-of-request,
                .admin-document-requests-page .fi-ta-table .fi-ta-header-cell-date-processed,
                .admin-document-requests-page .fi-ta-table .fi-ta-cell-date-processed {
                    width: 10rem !important;
                    min-width: 0 !important;
                }

                .admin-document-requests-page .fi-ta-table .fi-ta-header-cell-rejection-reason,
                .admin-document-requests-page .fi-ta-table .fi-ta-cell-rejection-reason {
                    width: 12rem !important;
                    min-width: 0 !important;
                }

                .admin-document-requests-pending .fi-ta-table > thead > tr:last-child > th:last-child,
                .admin-document-requests-pending .fi-ta-table > tbody > tr:not(.fi-ta-group-header-row) > td:last-child {
                    width: 14rem !important;
                    min-width: 12rem !important;
                }

                .admin-document-requests-ready_for_pickup .fi-ta-table > thead > tr:last-child > th:last-child,
                .admin-document-requests-ready_for_pickup .fi-ta-table > tbody > tr:not(.fi-ta-group-header-row) > td:last-child,
                .admin-document-requests-completed .fi-ta-table > thead > tr:last-child > th:last-child,
                .admin-document-requests-completed .fi-ta-table > tbody > tr:not(.fi-ta-group-header-row) > td:last-child,
                .admin-document-requests-rejected .fi-ta-table > thead > tr:last-child > th:last-child,
                .admin-document-requests-rejected .fi-ta-table > tbody > tr:not(.fi-ta-group-header-row) > td:last-child {
                    width: 8rem !important;
                    min-width: 8rem !important;
                }

                /* Keep the pending action column compact and give its space
                 * to the Details column. These widths total 100% for the
                 * visible pending columns. */
                .admin-document-requests-pending .fi-ta-table .fi-ta-header-cell-document-details,
                .admin-document-requests-pending .fi-ta-table .fi-ta-cell-document-details {
                    width: 18% !important;
                }

                .admin-document-requests-pending .fi-ta-table .fi-ta-header-cell-purpose-details,
                .admin-document-requests-pending .fi-ta-table .fi-ta-cell-purpose-details {
                    width: 31% !important;
                }

                .admin-document-requests-pending .fi-ta-table .fi-ta-header-cell-copy-type,
                .admin-document-requests-pending .fi-ta-table .fi-ta-cell-copy-type {
                    width: 12% !important;
                }

                .admin-document-requests-pending .fi-ta-table .fi-ta-header-cell-requested-by,
                .admin-document-requests-pending .fi-ta-table .fi-ta-cell-requested-by {
                    width: 11% !important;
                }

                .admin-document-requests-pending .fi-ta-table .fi-ta-header-cell-date-of-request,
                .admin-document-requests-pending .fi-ta-table .fi-ta-cell-date-of-request {
                    width: 16% !important;
                }

                .admin-document-requests-pending .fi-ta-table > thead > tr:last-child > th:last-child,
                .admin-document-requests-pending .fi-ta-table > tbody > tr:not(.fi-ta-group-header-row) > td:last-child {
                    width: 12% !important;
                    min-width: 12rem !important;
                }

                /* Keep the shared columns anchored when switching tabs. */
                .admin-document-requests-page .fi-ta-table .fi-ta-header-cell-document-details,
                .admin-document-requests-page .fi-ta-table .fi-ta-cell-document-details {
                    width: 18% !important;
                }

                .admin-document-requests-page .fi-ta-table .fi-ta-header-cell-purpose-details,
                .admin-document-requests-page .fi-ta-table .fi-ta-cell-purpose-details {
                    width: 31% !important;
                }

                .admin-document-requests-page .fi-ta-table > thead > tr:last-child > th:last-child,
                .admin-document-requests-page .fi-ta-table > tbody > tr:not(.fi-ta-group-header-row) > td:last-child {
                    width: 12% !important;
                    min-width: 12rem !important;
                }

                .admin-document-requests-page .fi-ta-table .fi-ta-cell-document-details .fi-ta-col,
                .admin-document-requests-page .fi-ta-table .fi-ta-cell-purpose-details .fi-ta-col {
                    min-width: 0;
                    overflow-wrap: anywhere;
                    white-space: normal;
                }
            }

            .admin-document-requests-page .fi-ta-table th,
            .admin-document-requests-page .fi-ta-table td:not(.fi-ta-group-header-cell) {
                padding: 1rem;
            }

            .admin-document-requests-page .fi-ta-table td:has(> .fi-ta-actions) {
                padding-left: 1rem;
                padding-right: 1rem;
                white-space: nowrap;
            }

            .admin-document-requests-page .fi-ta-table td:has(> .fi-ta-actions) > .fi-ta-actions {
                display: flex !important;
                flex-wrap: nowrap !important;
                align-items: center !important;
                width: 100%;
                margin-left: 0;
                justify-content: center !important;
                gap: 0.5rem;
                white-space: nowrap;
            }

            .admin-document-requests-page .fi-ta-table td:has(> .fi-ta-actions) > .fi-ta-actions > * {
                width: auto !important;
                min-width: 0 !important;
                flex: 0 0 auto !important;
                flex-shrink: 0 !important;
                margin: 0 !important;
            }

            .admin-document-requests-page .fi-ta-table td:has(> .fi-ta-actions) > .fi-ta-actions > .request-review-action {
                width: 4.25rem !important;
                min-width: 4.25rem !important;
                height: 2.25rem !important;
                box-sizing: border-box;
            }

            .admin-document-requests-page .fi-ta-table thead tr:last-child > th:last-child,
            .admin-document-requests-page .fi-ta-table thead tr:last-child > th:last-child > div {
                text-align: center !important;
                justify-content: center !important;
            }

            .admin-document-requests-page .fi-ta-table tbody tr:not(.fi-ta-group-header-row) {
                transition: background-color 150ms ease-in-out;
            }

            .admin-document-requests-page .fi-ta-table tbody tr:not(.fi-ta-group-header-row) > td {
                vertical-align: middle;
            }

            .admin-document-requests-page .fi-ta-table tbody tr:not(.fi-ta-group-header-row):hover {
                background-color: rgb(239 246 255);
            }

            .admin-document-requests-page .fi-ta-group-heading {
                font-size: 0.6875rem;
                font-weight: 600;
            }

            .dark .admin-document-requests-page .fi-ta-ctn,
            .dark .admin-document-requests-page .fi-ta-header,
            .dark .admin-document-requests-page .fi-ta-content,
            .dark .admin-document-requests-page .fi-ta-footer {
                border-color: rgb(75 85 99);
                background-color: transparent;
            }

            .dark .admin-document-requests-page .fi-ta-table tbody tr {
                border-color: rgb(75 85 99);
            }

            .dark .admin-document-requests-page .fi-ta-table,
            .dark .admin-document-requests-page .fi-ta-table thead,
            .dark .admin-document-requests-page .fi-ta-table tbody,
            .dark .admin-document-requests-page .fi-ta-table tfoot,
            .dark .admin-document-requests-page .fi-ta-table tbody tr {
                background-color: transparent !important;
            }

            .dark .admin-document-requests-page .fi-ta-table thead tr > th,
            .dark .admin-document-requests-page .fi-ta-table tbody tr > td,
            .dark .admin-document-requests-page .fi-ta-table tfoot tr > td {
                border-color: rgb(75 85 99);
                background-color: transparent !important;
                color: rgb(229 231 235);
            }

            .dark .admin-document-requests-page .fi-ta-table thead tr > th {
                background-color: transparent !important;
            }

            .dark .admin-document-requests-page .fi-ta-table tbody tr:hover {
                background-color: rgb(255 255 255 / 0.05);
            }

            .dark .admin-document-requests-page .fi-ta-table tbody tr.fi-ta-group-header-row > td {
                background-color: transparent !important;
            }

            .dark .admin-document-requests-page .fi-ta-table th,
            .dark .admin-document-requests-page .fi-ta-table td {
                color: rgb(229 231 235);
            }

            /* Gmail-style request state: new requests use the same selected
             * conversation shade and bold contents until the section is
             * opened again. */
            .admin-document-requests-page .fi-ta-table tbody tr:not(.fi-ta-group-header-row):not(.latest-request-unread) > td {
                background-color: #ffffff !important;
            }

            .admin-document-requests-page .fi-ta-table tbody tr.latest-request-unread > td {
                background-color: #f0f1ff !important;
            }

            .admin-document-requests-page .fi-ta-table tbody tr.latest-request-unread:hover > td {
                background-color: #f0f1ff !important;
            }

            .admin-document-requests-page .fi-ta-table tbody tr.latest-request-unread > td:first-child {
                border-left: 3px solid #6366f1;
            }

            .admin-document-requests-page .fi-ta-table tbody tr.latest-request-unread > td,
            .admin-document-requests-page .fi-ta-table tbody tr.latest-request-unread > td * {
                font-weight: 700 !important;
            }

            .dark .admin-document-requests-page .fi-ta-table tbody tr:not(.fi-ta-group-header-row):not(.latest-request-unread) > td {
                background-color: #1f2937 !important;
            }

            .dark .admin-document-requests-page .fi-ta-table tbody tr.latest-request-unread > td,
            .dark .admin-document-requests-page .fi-ta-table tbody tr.latest-request-unread:hover > td {
                background-color: #25253d !important;
            }
        </style>
    </div>
</x-filament-panels::page>

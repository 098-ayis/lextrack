<x-filament-panels::page>
    <div
        class="admin-documents-page admin-documents-section-{{ $this->activeSection }}"
        wire:poll.5s="refreshDocuments"
    >
        @php
            $activeSection = $this->activeSection;
            $statusCounts = $this->getStatusCounts();
        @endphp

        {{-- Page actions --}}
        <div class="mb-3 flex w-full items-center justify-end gap-2">
            <a
                href="{{ route('admin.documents.export', [
                    'section' => $activeSection,
                    'search' => $search,
                    'type' => $typeFilter,
                    'action' => $actionTypeFilter,
                    'office' => $officeUnitFilter,
                    'date' => $dateFilter,
                ]) }}"
                target="_blank"
                rel="noopener"
                class="documents-export-button inline-flex h-9 items-center gap-1 rounded-lg border border-gray-300 bg-white px-2 py-1.5 text-xs font-semibold text-gray-700 transition hover:bg-gray-50 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-white/10"
            >
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 3v12m0 0 4-4m-4 4-4-4M5 18v3h14v-3" />
                </svg>
                Export Excel
            </a>
            {{ $this->addDocumentAction }}
        </div>

        {{-- STATUS HEADER --}}
        <div class="mb-0 w-full overflow-x-auto border border-gray-300 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-900">
            <nav class="flex w-full min-w-[720px] items-stretch justify-start gap-2 px-3 py-2" aria-label="Document status">
                @foreach ([
                    'pending' => ['label' => 'Pending', 'icon' => 'heroicon-o-document-text'],
                    'incoming' => ['label' => 'Incoming', 'icon' => 'heroicon-o-inbox-arrow-down'],
                    'outgoing' => ['label' => 'Outgoing', 'icon' => 'heroicon-o-paper-airplane'],
                    'returned' => ['label' => 'Returned', 'icon' => 'heroicon-o-arrow-uturn-left'],
                    'completed' => ['label' => 'For Release', 'icon' => 'heroicon-o-check-circle'],
                    'rejected' => ['label' => 'Rejected', 'icon' => 'heroicon-o-x-circle'],
                    'archived' => ['label' => 'Archived', 'icon' => 'heroicon-o-archive-box'],
                ] as $section => $item)
                    <button
                        type="button"
                        wire:click="updateSection('{{ $section }}')"
                        wire:loading.attr="disabled"
                        x-on:click="window.history.replaceState({}, '', $el.dataset.sectionUrl)"
                        data-section-url="{{ \App\Filament\Pages\Document::getUrl(['section' => $section]) }}"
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

        {{-- FILTER PILLS --}}
        <div class="mb-0 flex w-full flex-wrap items-center gap-3 border-x border-gray-300 bg-white px-3 py-4 shadow-sm dark:border-gray-700 dark:bg-gray-900 sm:flex-nowrap sm:justify-start">
            <div class="relative w-full sm:w-96">
                <input
                    type="text"
                    wire:model.live.debounce.400ms="search"
                    placeholder="Search Document"
                    class="h-9 w-full rounded-full border border-gray-300 bg-white pl-3 pr-9 text-xs text-gray-900 focus:border-primary-500 focus:ring-primary-500 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100 dark:placeholder:text-gray-400"
                >
                <svg class="absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-800 dark:text-gray-200" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.35-4.35m2.1-5.4a7.5 7.5 0 1 1-15 0 7.5 7.5 0 0 1 15 0Z" />
                </svg>
            </div>

            <div class="flex items-center gap-1.5">
                <div class="relative w-full sm:w-44">
                    <select
                        wire:model.live="typeFilter"
                        class="h-10 w-full appearance-none rounded-full border border-gray-300 bg-white pl-3 pr-9 text-xs font-semibold text-gray-900 focus:outline-none focus:ring-0 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100"
                    >
                        <option value="">All Document Types</option>
                        @foreach (\App\Models\DocumentType::orderBy('type_name')->get() as $type)
                            <option value="{{ $type->type_name }}">{{ $type->type_name }}</option>
                        @endforeach
                    </select>
                    <svg class="pointer-events-none absolute right-2.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-gray-500 dark:text-gray-400" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 0 1 1.06.02L10 11.168l3.71-3.938a.75.75 0 1 1 1.08 1.04l-4.25 4.5a.75.75 0 0 1-1.08 0l-4.25-4.5a.75.75 0 0 1 .02-1.06Z" clip-rule="evenodd" />
                    </svg>
                </div>

                @if ($typeFilter)
                    <button
                        type="button"
                        wire:click="clearTypeFilter"
                        class="flex h-[34px] w-[34px] items-center justify-center rounded-full border border-gray-300 bg-white text-gray-500 hover:bg-gray-50 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-gray-700"
                        title="Clear document type"
                        aria-label="Clear document type filter"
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
                    aria-label="Filter by upload date"
                    class="peer h-9 w-full appearance-none rounded-full border border-gray-300 bg-white pl-9 pr-3 text-xs focus:border-primary-500 focus:text-gray-500 focus:ring-primary-500 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-200"
                >
                <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-500 dark:text-gray-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3.5" y="5" width="17" height="15.5" rx="2" />
                    <path d="M7.5 3.5v3M16.5 3.5v3M3.5 9h17" />
                </svg>
            </div>

        </div>

        {{-- FILAMENT DOCUMENT TABLE --}}
        <div
            class="documents-table-container"
            x-data
            x-init="$nextTick(() => { const row = $el.querySelector('.document-highlighted'); if (row) row.scrollIntoView({ behavior: 'smooth', block: 'center' }); })"
        >
            {{ $this->table }}
        </div>

        <style>
            .fi-page-content {
                gap: 0 !important;
            }

            /* Keep selected files at the top and the browse/drop target below. */
            .admin-document-upload-files .filepond--root .filepond--list-scroller {
                top: 0 !important;
                transform: translate3d(0, 0, 0) !important;
                margin-top: 0 !important;
            }

            .admin-document-upload-files .filepond--root .filepond--drop-label {
                top: auto !important;
                bottom: 0 !important;
            }

            .admin-document-upload-files .filepond--root .filepond--item-panel {
                background-color: #e5e7eb !important;
                border: 1px solid #9ca3af !important;
            }

            .admin-document-upload-files .filepond--root .filepond--file-info-main,
            .admin-document-upload-files .filepond--root .filepond--file-info-sub,
            .admin-document-upload-files .filepond--root .filepond--file-status-main,
            .admin-document-upload-files .filepond--root .filepond--file-status-sub {
                color: #374151 !important;
            }

            .admin-document-upload-files .filepond--root .filepond--item[data-filepond-item-state="processing-complete"] .filepond--item-panel {
                background-color: #dcfce7 !important;
                border-color: #166534 !important;
            }

            .admin-document-upload-files .filepond--root .filepond--item[data-filepond-item-state="processing-complete"] .filepond--file-info-main,
            .admin-document-upload-files .filepond--root .filepond--item[data-filepond-item-state="processing-complete"] .filepond--file-info-sub,
            .admin-document-upload-files .filepond--root .filepond--item[data-filepond-item-state="processing-complete"] .filepond--file-status-main,
            .admin-document-upload-files .filepond--root .filepond--item[data-filepond-item-state="processing-complete"] .filepond--file-status-sub {
                color: #14532d !important;
            }

            /* The action modal is teleported outside the page wrapper, so also
             * target the integrated FilePond roots directly. */
            .filepond--root[data-style-panel-layout~="integrated"] .filepond--item-panel,
            .filepond--root[data-style-panel-layout~="integrated"] .filepond--item > .filepond--panel {
                background-color: #e5e7eb !important;
                border: 1px solid #9ca3af !important;
            }

            .filepond--root[data-style-panel-layout~="integrated"] .filepond--file-info-main,
            .filepond--root[data-style-panel-layout~="integrated"] .filepond--file-info-sub,
            .filepond--root[data-style-panel-layout~="integrated"] .filepond--file-status-main,
            .filepond--root[data-style-panel-layout~="integrated"] .filepond--file-status-sub {
                color: #374151 !important;
            }

            .filepond--root[data-style-panel-layout~="integrated"] .filepond--item[data-filepond-item-state="processing-complete"] .filepond--item-panel,
            .filepond--root[data-style-panel-layout~="integrated"] .filepond--item[data-filepond-item-state="processing-complete"] > .filepond--panel {
                background-color: #dcfce7 !important;
                border-color: #166534 !important;
            }

            .filepond--root[data-style-panel-layout~="integrated"] .filepond--item[data-filepond-item-state="processing-complete"] .filepond--file-info-main,
            .filepond--root[data-style-panel-layout~="integrated"] .filepond--item[data-filepond-item-state="processing-complete"] .filepond--file-info-sub,
            .filepond--root[data-style-panel-layout~="integrated"] .filepond--item[data-filepond-item-state="processing-complete"] .filepond--file-status-main,
            .filepond--root[data-style-panel-layout~="integrated"] .filepond--item[data-filepond-item-state="processing-complete"] .filepond--file-status-sub {
                color: #14532d !important;
            }

            .filepond--root[data-style-panel-layout~="integrated"] .filepond--item[data-filepond-item-state*="error"] .filepond--item-panel,
            .filepond--root[data-style-panel-layout~="integrated"] .filepond--item[data-filepond-item-state*="error"] > .filepond--panel,
            .filepond--root[data-style-panel-layout~="integrated"] .filepond--item[data-filepond-item-state*="invalid"] .filepond--item-panel,
            .filepond--root[data-style-panel-layout~="integrated"] .filepond--item[data-filepond-item-state*="invalid"] > .filepond--panel {
                background-color: #fee2e2 !important;
                border-color: #991b1b !important;
            }

            .filepond--root[data-style-panel-layout~="integrated"] .filepond--item[data-filepond-item-state*="error"] .filepond--file-info-main,
            .filepond--root[data-style-panel-layout~="integrated"] .filepond--item[data-filepond-item-state*="error"] .filepond--file-info-sub,
            .filepond--root[data-style-panel-layout~="integrated"] .filepond--item[data-filepond-item-state*="error"] .filepond--file-status-main,
            .filepond--root[data-style-panel-layout~="integrated"] .filepond--item[data-filepond-item-state*="error"] .filepond--file-status-sub,
            .filepond--root[data-style-panel-layout~="integrated"] .filepond--item[data-filepond-item-state*="invalid"] .filepond--file-info-main,
            .filepond--root[data-style-panel-layout~="integrated"] .filepond--item[data-filepond-item-state*="invalid"] .filepond--file-info-sub,
            .filepond--root[data-style-panel-layout~="integrated"] .filepond--item[data-filepond-item-state*="invalid"] .filepond--file-status-main,
            .filepond--root[data-style-panel-layout~="integrated"] .filepond--item[data-filepond-item-state*="invalid"] .filepond--file-status-sub {
                color: #991b1b !important;
            }

            /* Match the client upload appearance on both admin upload boxes. */
            .filepond--item-panel {
                background-color: #e5e7eb !important;
                border: 1px solid #9ca3af !important;
            }

            .filepond--file-info-main,
            .filepond--file-info-sub,
            .filepond--file-status-main,
            .filepond--file-status-sub {
                color: #374151 !important;
            }

            .filepond--item[data-filepond-item-state="processing-complete"] .filepond--item-panel {
                background-color: #dcfce7 !important;
                border-color: #166534 !important;
            }

            .filepond--item[data-filepond-item-state="processing-complete"] .filepond--file-info-main,
            .filepond--item[data-filepond-item-state="processing-complete"] .filepond--file-info-sub,
            .filepond--item[data-filepond-item-state="processing-complete"] .filepond--file-status-main,
            .filepond--item[data-filepond-item-state="processing-complete"] .filepond--file-status-sub {
                color: #14532d !important;
            }

            .filepond--item[data-filepond-item-state*="error"] .filepond--item-panel,
            .filepond--item[data-filepond-item-state*="invalid"] .filepond--item-panel {
                background-color: #fee2e2 !important;
                border-color: #991b1b !important;
            }

            .filepond--item[data-filepond-item-state*="error"] .filepond--file-info-main,
            .filepond--item[data-filepond-item-state*="error"] .filepond--file-info-sub,
            .filepond--item[data-filepond-item-state*="error"] .filepond--file-status-main,
            .filepond--item[data-filepond-item-state*="error"] .filepond--file-status-sub,
            .filepond--item[data-filepond-item-state*="invalid"] .filepond--file-info-main,
            .filepond--item[data-filepond-item-state*="invalid"] .filepond--file-info-sub,
            .filepond--item[data-filepond-item-state*="invalid"] .filepond--file-status-main,
            .filepond--item[data-filepond-item-state*="invalid"] .filepond--file-status-sub {
                color: #991b1b !important;
            }

            .admin-documents-page .fi-ta {
                border-radius: 0;
                box-shadow: none;
            }

            .admin-documents-page .fi-ta-ctn {
                border-radius: 0;
                border: 1px solid rgb(209 213 219);
                border-color: rgb(209 213 219);
                box-shadow: 0 1px 2px 0 rgb(0 0 0 / 0.05);
            }

            .admin-documents-page .fi-ta-cell.fi-align-center > .fi-ta-col {
                justify-content: center;
            }

            .admin-documents-page .fi-ta-cell.fi-align-end > .fi-ta-col {
                justify-content: flex-end;
            }

            .admin-documents-page .fi-ta-cell.fi-align-start > .fi-ta-col,
            .admin-documents-page .fi-ta-cell.fi-align-left > .fi-ta-col {
                justify-content: flex-start;
            }

            .admin-documents-page .fi-ta-content {
                max-height: calc(100vh - 18rem);
                overflow: auto;
            }

            .admin-documents-page .fi-ta-table {
                font-size: 0.75rem;
            }

            /* Keep the page controls and every piece of table text on one
             * shared 12px scale. Some Filament columns and custom cell views
             * add their own text-size
             * utility classes, so normalize the rendered table descendants
             * here without changing their existing weights or colors. */
            .admin-documents-page :where(button, button *, a, a *, input, select, option) {
                font-size: 0.75rem !important;
            }

            .admin-documents-page .fi-ta-table :where(th, td, th *, td *) {
                font-size: 0.75rem !important;
            }

            .admin-documents-page .document-type-badge {
                box-sizing: border-box;
                width: 8rem;
                min-width: 8rem;
                max-width: 100%;
                overflow: hidden;
                background-color: color-mix(in srgb, var(--badge-color) 14%, white);
                color: var(--badge-color);
                border: 1px solid color-mix(in srgb, var(--badge-color) 18%, transparent);
                text-overflow: ellipsis;
                white-space: nowrap;
            }

            .admin-documents-page .document-table-type-badge {
                width: auto;
                min-width: 0;
                max-width: 10rem;
                padding-left: 0.375rem;
                padding-right: 0.375rem;
                font-size: 0.625rem !important;
                border-radius: 9999px;
            }

            .dark .admin-documents-page .document-type-badge {
                background-color: color-mix(in srgb, var(--badge-color) 24%, #111827) !important;
                color: color-mix(in srgb, var(--badge-color) 55%, white) !important;
                border-color: color-mix(in srgb, var(--badge-color) 42%, #4b5563) !important;
            }

            .admin-documents-page .action-type-badge {
                width: 10rem;
                min-width: 10rem;
                background-color: color-mix(in srgb, var(--badge-color) 14%, white);
                color: var(--badge-color);
                border: 1px solid color-mix(in srgb, var(--badge-color) 18%, transparent);
            }

            .admin-documents-page .action-type-badge-long {
                font-size: 0.65rem !important;
            }

            .dark .admin-documents-page .action-type-badge {
                background-color: color-mix(in srgb, var(--badge-color) 24%, #111827) !important;
                color: color-mix(in srgb, var(--badge-color) 55%, white) !important;
                border-color: color-mix(in srgb, var(--badge-color) 42%, #4b5563) !important;
            }

            /* Keep the shared headers anchored while tab-specific columns
             * use the remaining space. */
            @media (min-width: 64rem) {
                .admin-documents-page .fi-ta-table {
                    width: 100%;
                    min-width: 0;
                    table-layout: fixed;
                }

                .admin-documents-page .fi-ta-table .fi-ta-header-cell-document-details,
                .admin-documents-page .fi-ta-table .fi-ta-cell-document-details {
                    width: 28% !important;
                    min-width: 0 !important;
                }

                .admin-documents-page .fi-ta-table .fi-ta-header-cell-created-at,
                .admin-documents-page .fi-ta-table .fi-ta-cell-created-at {
                    width: 16% !important;
                    min-width: 0 !important;
                }

                .admin-documents-page .fi-ta-table > thead > tr:last-child > th:last-child,
                .admin-documents-page .fi-ta-table > tbody > tr:not(.fi-ta-group-header-row) > td:last-child {
                    width: 12% !important;
                    min-width: 12rem !important;
                }

                .admin-documents-page .fi-ta-table .fi-ta-header-cell-description,
                .admin-documents-page .fi-ta-table .fi-ta-cell-description,
                .admin-documents-page .fi-ta-table .fi-ta-header-cell-transmittal,
                .admin-documents-page .fi-ta-table .fi-ta-cell-transmittal,
                .admin-documents-page .fi-ta-table .fi-ta-header-cell-uploaded-by,
                .admin-documents-page .fi-ta-table .fi-ta-cell-uploaded-by,
                .admin-documents-page .fi-ta-table .fi-ta-header-cell-subjects,
                .admin-documents-page .fi-ta-table .fi-ta-cell-subjects,
                .admin-documents-page .fi-ta-table .fi-ta-header-cell-action-type,
                .admin-documents-page .fi-ta-table .fi-ta-cell-action-type,
                .admin-documents-page .fi-ta-table .fi-ta-header-cell-deadline-details,
                .admin-documents-page .fi-ta-table .fi-ta-cell-deadline-details,
                .admin-documents-page .fi-ta-table .fi-ta-header-cell-outgoing-date,
                .admin-documents-page .fi-ta-table .fi-ta-cell-outgoing-date,
                .admin-documents-page .fi-ta-table .fi-ta-header-cell-sent-details,
                .admin-documents-page .fi-ta-table .fi-ta-cell-sent-details,
                .admin-documents-page .fi-ta-table .fi-ta-header-cell-returned-details,
                .admin-documents-page .fi-ta-table .fi-ta-cell-returned-details,
                .admin-documents-page .fi-ta-table .fi-ta-header-cell-updated-at,
                .admin-documents-page .fi-ta-table .fi-ta-cell-updated-at,
                .admin-documents-page .fi-ta-table .fi-ta-header-cell-rejection-reason,
                .admin-documents-page .fi-ta-table .fi-ta-cell-rejection-reason,
                .admin-documents-page .fi-ta-table .fi-ta-header-cell-archived-at,
                .admin-documents-page .fi-ta-table .fi-ta-cell-archived-at {
                    min-width: 0 !important;
                }

                .admin-documents-section-pending .fi-ta-table .fi-ta-header-cell-description,
                .admin-documents-section-pending .fi-ta-table .fi-ta-cell-description,
                .admin-documents-section-pending .fi-ta-table .fi-ta-header-cell-transmittal,
                .admin-documents-section-pending .fi-ta-table .fi-ta-cell-transmittal,
                .admin-documents-section-pending .fi-ta-table .fi-ta-header-cell-uploaded-by,
                .admin-documents-section-pending .fi-ta-table .fi-ta-cell-uploaded-by {
                    width: 14.6667% !important;
                }

                /* Outgoing keeps Upload Date directly after Document, but
                 * gives Sent enough room for long office names. */
                .admin-documents-section-outgoing .fi-ta-table .fi-ta-header-cell-document-details,
                .admin-documents-section-outgoing .fi-ta-table .fi-ta-cell-document-details {
                    width: 24% !important;
                }

                .admin-documents-section-outgoing .fi-ta-table .fi-ta-header-cell-created-at,
                .admin-documents-section-outgoing .fi-ta-table .fi-ta-cell-created-at {
                    width: 16% !important;
                }

                .admin-documents-section-outgoing .fi-ta-table .fi-ta-header-cell-outgoing-date,
                .admin-documents-section-outgoing .fi-ta-table .fi-ta-cell-outgoing-date {
                    width: 16% !important;
                }

                .admin-documents-section-outgoing .fi-ta-table .fi-ta-header-cell-sent-details,
                .admin-documents-section-outgoing .fi-ta-table .fi-ta-cell-sent-details {
                    width: 32% !important;
                }

                .admin-documents-section-outgoing .fi-ta-table .fi-ta-header-cell-returned-details,
                .admin-documents-section-outgoing .fi-ta-table .fi-ta-cell-returned-details {
                    width: 13% !important;
                }

                .admin-documents-section-outgoing .fi-ta-table > thead > tr:last-child > th:last-child,
                .admin-documents-section-outgoing .fi-ta-table > tbody > tr:not(.fi-ta-group-header-row) > td:last-child {
                    width: 12% !important;
                    min-width: 0 !important;
                }

                .admin-documents-section-completed .fi-ta-table .fi-ta-header-cell-updated-at,
                .admin-documents-section-completed .fi-ta-table .fi-ta-cell-updated-at,
                .admin-documents-section-rejected .fi-ta-table .fi-ta-header-cell-rejection-reason,
                .admin-documents-section-rejected .fi-ta-table .fi-ta-cell-rejection-reason,
                .admin-documents-section-archived .fi-ta-table .fi-ta-header-cell-archived-at,
                .admin-documents-section-archived .fi-ta-table .fi-ta-cell-archived-at {
                    width: 44% !important;
                }

                .admin-documents-section-completed .fi-ta-table .fi-ta-header-cell-updated-at,
                .admin-documents-section-completed .fi-ta-table .fi-ta-cell-updated-at {
                    text-align: center;
                }

                .admin-documents-section-completed .fi-ta-table .fi-ta-header-cell-updated-at > div,
                .admin-documents-section-completed .fi-ta-table .fi-ta-cell-updated-at > .fi-ta-col {
                    justify-content: center;
                    text-align: center;
                }

                /* Incoming is kept inside the available panel width. Keep the
                 * document column compact so the following columns start
                 * earlier and remain visible without horizontal scrolling. */
                .admin-documents-section-incoming .fi-ta-table {
                    width: 100%;
                    min-width: 0 !important;
                    table-layout: fixed;
                }

                .admin-documents-section-incoming .fi-ta-table .fi-ta-header-cell-document-details,
                .admin-documents-section-incoming .fi-ta-table .fi-ta-cell-document-details {
                    width: 25% !important;
                }

                .admin-documents-section-incoming .fi-ta-table .fi-ta-header-cell-created-at,
                .admin-documents-section-incoming .fi-ta-table .fi-ta-cell-created-at {
                    width: 14% !important;
                }

                .admin-documents-section-incoming .fi-ta-table .fi-ta-header-cell-subjects,
                .admin-documents-section-incoming .fi-ta-table .fi-ta-cell-subjects {
                    width: 27% !important;
                }

                .admin-documents-section-incoming .fi-ta-table .fi-ta-header-cell-action-type,
                .admin-documents-section-incoming .fi-ta-table .fi-ta-cell-action-type,
                .admin-documents-section-incoming .fi-ta-table .fi-ta-header-cell-deadline-details,
                .admin-documents-section-incoming .fi-ta-table .fi-ta-cell-deadline-details {
                    width: 11% !important;
                }

                .admin-documents-section-incoming .fi-ta-table > thead > tr:last-child > th:last-child,
                .admin-documents-section-incoming .fi-ta-table > tbody > tr:not(.fi-ta-group-header-row) > td:last-child {
                    width: 12% !important;
                    min-width: 0 !important;
                }

                .admin-documents-section-incoming .document-type-badge,
                .admin-documents-section-incoming .action-type-badge {
                    width: 100%;
                    min-width: 0;
                }

                .admin-documents-section-incoming .document-table-type-badge {
                    width: auto;
                    min-width: 0;
                    max-width: 10rem;
                    padding-left: 0.375rem;
                    padding-right: 0.375rem;
                    font-size: 0.625rem !important;
                    border-radius: 9999px;
                }

                .admin-documents-section-incoming .fi-ta-cell-deadline-details > .fi-ta-col > a {
                    min-width: 0;
                    max-width: 100%;
                    overflow-wrap: anywhere;
                }

                .admin-documents-section-returned .fi-ta-table {
                    width: 100%;
                    min-width: 0 !important;
                    table-layout: fixed;
                }

                .admin-documents-section-returned .fi-ta-table .fi-ta-header-cell-document-details,
                .admin-documents-section-returned .fi-ta-table .fi-ta-cell-document-details {
                    width: 18% !important;
                }

                .admin-documents-section-returned .fi-ta-table .fi-ta-header-cell-subjects,
                .admin-documents-section-returned .fi-ta-table .fi-ta-cell-subjects {
                    width: 18% !important;
                }

                .admin-documents-section-returned .fi-ta-table .fi-ta-header-cell-created-at,
                .admin-documents-section-returned .fi-ta-table .fi-ta-cell-created-at {
                    width: 13% !important;
                }

                .admin-documents-section-returned .fi-ta-table .fi-ta-header-cell-returned-details,
                .admin-documents-section-returned .fi-ta-table .fi-ta-cell-returned-details {
                    width: 18% !important;
                }

                .admin-documents-section-returned .fi-ta-table .fi-ta-header-cell-action-type,
                .admin-documents-section-returned .fi-ta-table .fi-ta-cell-action-type {
                    width: 13% !important;
                    min-width: 0 !important;
                }

                .admin-documents-section-returned .action-type-badge {
                    width: 100%;
                    min-width: 0;
                    max-width: 100%;
                    overflow: hidden;
                    text-overflow: ellipsis;
                    white-space: nowrap;
                }

                .admin-documents-section-returned .fi-ta-table .fi-ta-header-cell-return-remarks,
                .admin-documents-section-returned .fi-ta-table .fi-ta-cell-return-remarks {
                    width: 10% !important;
                }

                .admin-documents-section-returned .fi-ta-table > thead > tr:last-child > th:last-child,
                .admin-documents-section-returned .fi-ta-table > tbody > tr:not(.fi-ta-group-header-row) > td:last-child {
                    width: 10% !important;
                    min-width: 0 !important;
                }

                /* Completed and rejected both have five columns. Keep each
                 * column on an even share of the table so the final actions do
                 * not sit separated by an oversized middle column. */
                .admin-documents-section-completed .fi-ta-table,
                .admin-documents-section-rejected .fi-ta-table {
                    width: 100%;
                    min-width: 0 !important;
                    table-layout: fixed;
                }

                .admin-documents-section-completed .fi-ta-table .fi-ta-header-cell-document-details,
                .admin-documents-section-completed .fi-ta-table .fi-ta-cell-document-details,
                .admin-documents-section-rejected .fi-ta-table .fi-ta-header-cell-document-details,
                .admin-documents-section-rejected .fi-ta-table .fi-ta-cell-document-details,
                .admin-documents-section-completed .fi-ta-table .fi-ta-header-cell-document-type,
                .admin-documents-section-completed .fi-ta-table .fi-ta-cell-document-type,
                .admin-documents-section-rejected .fi-ta-table .fi-ta-header-cell-document-type,
                .admin-documents-section-rejected .fi-ta-table .fi-ta-cell-document-type,
                .admin-documents-section-completed .fi-ta-table .fi-ta-header-cell-created-at,
                .admin-documents-section-completed .fi-ta-table .fi-ta-cell-created-at,
                .admin-documents-section-rejected .fi-ta-table .fi-ta-header-cell-created-at,
                .admin-documents-section-rejected .fi-ta-table .fi-ta-cell-created-at,
                .admin-documents-section-completed .fi-ta-table .fi-ta-header-cell-updated-at,
                .admin-documents-section-completed .fi-ta-table .fi-ta-cell-updated-at,
                .admin-documents-section-rejected .fi-ta-table .fi-ta-header-cell-rejection-reason,
                .admin-documents-section-rejected .fi-ta-table .fi-ta-cell-rejection-reason {
                    width: 20% !important;
                    min-width: 0 !important;
                }

                .admin-documents-section-completed .fi-ta-table > thead > tr:last-child > th:last-child,
                .admin-documents-section-completed .fi-ta-table > tbody > tr:not(.fi-ta-group-header-row) > td:last-child,
                .admin-documents-section-rejected .fi-ta-table > thead > tr:last-child > th:last-child,
                .admin-documents-section-rejected .fi-ta-table > tbody > tr:not(.fi-ta-group-header-row) > td:last-child {
                    width: 11rem !important;
                    min-width: 11rem !important;
                }

                /* Archived also has five columns. Give Upload Date and
                 * Archived At the same share as the surrounding columns so
                 * the date does not sit too close to Document Type. */
                .admin-documents-section-archived .fi-ta-table {
                    width: 100%;
                    min-width: 0 !important;
                    table-layout: fixed;
                }

                .admin-documents-section-archived .fi-ta-table .fi-ta-header-cell-document-details,
                .admin-documents-section-archived .fi-ta-table .fi-ta-cell-document-details,
                .admin-documents-section-archived .fi-ta-table .fi-ta-header-cell-document-type,
                .admin-documents-section-archived .fi-ta-table .fi-ta-cell-document-type,
                .admin-documents-section-archived .fi-ta-table .fi-ta-header-cell-created-at,
                .admin-documents-section-archived .fi-ta-table .fi-ta-cell-created-at,
                .admin-documents-section-archived .fi-ta-table .fi-ta-header-cell-archived-at,
                .admin-documents-section-archived .fi-ta-table .fi-ta-cell-archived-at {
                    width: 20% !important;
                    min-width: 0 !important;
                }

                .admin-documents-section-archived .fi-ta-table > thead > tr:last-child > th:last-child,
                .admin-documents-section-archived .fi-ta-table > tbody > tr:not(.fi-ta-group-header-row) > td:last-child {
                    width: 11rem !important;
                    min-width: 11rem !important;
                }

            }

            /* Each status tab has a different number of columns. Override the
             * shared Filament widths with a complete 100% grid per tab so the
             * action column cannot create unused space on the right. */
            @media (min-width: 64rem) {
                .admin-documents-section-pending .fi-ta-table .fi-ta-header-cell-document-details,
                .admin-documents-section-pending .fi-ta-table .fi-ta-cell-document-details { width: 20% !important; }
                .admin-documents-section-pending .fi-ta-table .fi-ta-header-cell-document-type,
                .admin-documents-section-pending .fi-ta-table .fi-ta-cell-document-type { width: 11% !important; }
                .admin-documents-section-pending .fi-ta-table .fi-ta-header-cell-created-at,
                .admin-documents-section-pending .fi-ta-table .fi-ta-cell-created-at { width: 13% !important; }
                .admin-documents-section-pending .fi-ta-table .fi-ta-header-cell-description,
                .admin-documents-section-pending .fi-ta-table .fi-ta-cell-description { width: 20% !important; }
                .admin-documents-section-pending .fi-ta-table .fi-ta-header-cell-transmittal,
                .admin-documents-section-pending .fi-ta-table .fi-ta-cell-transmittal { width: 10% !important; }
                .admin-documents-section-pending .fi-ta-table .fi-ta-header-cell-uploaded-by,
                .admin-documents-section-pending .fi-ta-table .fi-ta-cell-uploaded-by { width: 8% !important; }
                .admin-documents-section-pending .fi-ta-table > thead > tr:last-child > th:last-child,
                .admin-documents-section-pending .fi-ta-table > tbody > tr:not(.fi-ta-group-header-row) > td:last-child {
                    width: 18% !important;
                    min-width: 14rem !important;
                }

                .admin-documents-section-incoming .fi-ta-table .fi-ta-header-cell-document-details,
                .admin-documents-section-incoming .fi-ta-table .fi-ta-cell-document-details { width: 19% !important; }
                .admin-documents-section-incoming .fi-ta-table .fi-ta-header-cell-subjects,
                .admin-documents-section-incoming .fi-ta-table .fi-ta-cell-subjects { width: 21% !important; }
                .admin-documents-section-incoming .fi-ta-table .fi-ta-header-cell-document-type,
                .admin-documents-section-incoming .fi-ta-table .fi-ta-cell-document-type { width: 12% !important; }
                .admin-documents-section-incoming .fi-ta-table .fi-ta-header-cell-created-at,
                .admin-documents-section-incoming .fi-ta-table .fi-ta-cell-created-at { width: 14% !important; }
                .admin-documents-section-incoming .fi-ta-table .fi-ta-header-cell-action-type,
                .admin-documents-section-incoming .fi-ta-table .fi-ta-cell-action-type { width: 11% !important; }
                .admin-documents-section-incoming .fi-ta-table .fi-ta-header-cell-deadline-details,
                .admin-documents-section-incoming .fi-ta-table .fi-ta-cell-deadline-details { width: 12% !important; }
                .admin-documents-section-incoming .fi-ta-table > thead > tr:last-child > th:last-child,
                .admin-documents-section-incoming .fi-ta-table > tbody > tr:not(.fi-ta-group-header-row) > td:last-child {
                    width: 11% !important;
                    min-width: 9.5rem !important;
                }

                .admin-documents-section-outgoing .fi-ta-table .fi-ta-header-cell-document-details,
                .admin-documents-section-outgoing .fi-ta-table .fi-ta-cell-document-details { width: 18% !important; }
                .admin-documents-section-outgoing .fi-ta-table .fi-ta-header-cell-document-type,
                .admin-documents-section-outgoing .fi-ta-table .fi-ta-cell-document-type { width: 10% !important; }
                .admin-documents-section-outgoing .fi-ta-table .fi-ta-header-cell-created-at,
                .admin-documents-section-outgoing .fi-ta-table .fi-ta-cell-created-at { width: 12% !important; }
                .admin-documents-section-outgoing .fi-ta-table .fi-ta-header-cell-outgoing-date,
                .admin-documents-section-outgoing .fi-ta-table .fi-ta-cell-outgoing-date { width: 10% !important; }
                .admin-documents-section-outgoing .fi-ta-table .fi-ta-header-cell-sent-details,
                .admin-documents-section-outgoing .fi-ta-table .fi-ta-cell-sent-details { width: 11% !important; }
                .admin-documents-section-outgoing .fi-ta-table .fi-ta-header-cell-returned-details,
                .admin-documents-section-outgoing .fi-ta-table .fi-ta-cell-returned-details { width: 11% !important; }
                .admin-documents-section-outgoing .fi-ta-table .fi-ta-header-cell-action-type,
                .admin-documents-section-outgoing .fi-ta-table .fi-ta-cell-action-type { width: 10% !important; }
                .admin-documents-section-outgoing .fi-ta-table .fi-ta-header-cell-deadline-details,
                .admin-documents-section-outgoing .fi-ta-table .fi-ta-cell-deadline-details { width: 16% !important; }
                .admin-documents-section-outgoing .fi-ta-table > thead > tr:last-child > th:last-child,
                .admin-documents-section-outgoing .fi-ta-table > tbody > tr:not(.fi-ta-group-header-row) > td:last-child {
                    width: 12% !important;
                    min-width: 9.5rem !important;
                }

                .admin-documents-section-completed .fi-ta-table .fi-ta-header-cell-document-details,
                .admin-documents-section-completed .fi-ta-table .fi-ta-cell-document-details,
                .admin-documents-section-rejected .fi-ta-table .fi-ta-header-cell-document-details,
                .admin-documents-section-rejected .fi-ta-table .fi-ta-cell-document-details,
                .admin-documents-section-archived .fi-ta-table .fi-ta-header-cell-document-details,
                .admin-documents-section-archived .fi-ta-table .fi-ta-cell-document-details { width: 27% !important; }

                .admin-documents-section-completed .fi-ta-table .fi-ta-header-cell-document-type,
                .admin-documents-section-completed .fi-ta-table .fi-ta-cell-document-type,
                .admin-documents-section-rejected .fi-ta-table .fi-ta-header-cell-document-type,
                .admin-documents-section-rejected .fi-ta-table .fi-ta-cell-document-type,
                .admin-documents-section-archived .fi-ta-table .fi-ta-header-cell-document-type,
                .admin-documents-section-archived .fi-ta-table .fi-ta-cell-document-type { width: 16% !important; }

                .admin-documents-section-completed .fi-ta-table .fi-ta-header-cell-created-at,
                .admin-documents-section-completed .fi-ta-table .fi-ta-cell-created-at,
                .admin-documents-section-rejected .fi-ta-table .fi-ta-header-cell-created-at,
                .admin-documents-section-rejected .fi-ta-table .fi-ta-cell-created-at,
                .admin-documents-section-archived .fi-ta-table .fi-ta-header-cell-created-at,
                .admin-documents-section-archived .fi-ta-table .fi-ta-cell-created-at { width: 18% !important; }

                .admin-documents-section-completed .fi-ta-table .fi-ta-header-cell-updated-at,
                .admin-documents-section-completed .fi-ta-table .fi-ta-cell-updated-at,
                .admin-documents-section-rejected .fi-ta-table .fi-ta-header-cell-rejection-reason,
                .admin-documents-section-rejected .fi-ta-table .fi-ta-cell-rejection-reason,
                .admin-documents-section-archived .fi-ta-table .fi-ta-header-cell-archived-at,
                .admin-documents-section-archived .fi-ta-table .fi-ta-cell-archived-at { width: 27% !important; }

                .admin-documents-section-completed .fi-ta-table > thead > tr:last-child > th:last-child,
                .admin-documents-section-completed .fi-ta-table > tbody > tr:not(.fi-ta-group-header-row) > td:last-child,
                .admin-documents-section-rejected .fi-ta-table > thead > tr:last-child > th:last-child,
                .admin-documents-section-rejected .fi-ta-table > tbody > tr:not(.fi-ta-group-header-row) > td:last-child,
                .admin-documents-section-archived .fi-ta-table > thead > tr:last-child > th:last-child,
                .admin-documents-section-archived .fi-ta-table > tbody > tr:not(.fi-ta-group-header-row) > td:last-child {
                    width: 12% !important;
                    min-width: 9.5rem !important;
                }

                /* The date columns are short values, so keep them close to
                 * one another and give the document/reason text the space it
                 * actually needs. */
                .admin-documents-section-completed .fi-ta-table .fi-ta-header-cell-document-details,
                .admin-documents-section-completed .fi-ta-table .fi-ta-cell-document-details { width: 34% !important; }
                .admin-documents-section-completed .fi-ta-table .fi-ta-header-cell-updated-at,
                .admin-documents-section-completed .fi-ta-table .fi-ta-cell-updated-at { width: 20% !important; }

                .admin-documents-section-rejected .fi-ta-table .fi-ta-header-cell-document-details,
                .admin-documents-section-rejected .fi-ta-table .fi-ta-cell-document-details { width: 28% !important; }
                .admin-documents-section-rejected .fi-ta-table .fi-ta-header-cell-document-type,
                .admin-documents-section-rejected .fi-ta-table .fi-ta-cell-document-type { width: 16% !important; }
                .admin-documents-section-rejected .fi-ta-table .fi-ta-header-cell-created-at,
                .admin-documents-section-rejected .fi-ta-table .fi-ta-cell-created-at { width: 16% !important; }
                .admin-documents-section-rejected .fi-ta-table .fi-ta-header-cell-rejection-reason,
                .admin-documents-section-rejected .fi-ta-table .fi-ta-cell-rejection-reason { width: 28% !important; }

                .admin-documents-section-archived .fi-ta-table .fi-ta-header-cell-document-details,
                .admin-documents-section-archived .fi-ta-table .fi-ta-cell-document-details { width: 32% !important; }
                .admin-documents-section-archived .fi-ta-table .fi-ta-header-cell-archived-at,
                .admin-documents-section-archived .fi-ta-table .fi-ta-cell-archived-at { width: 22% !important; }
            }

            .admin-documents-page .fi-ta-table th,
            .admin-documents-page .fi-ta-table td {
                padding-left: 1rem;
                padding-right: 1rem;
            }

            /* Prevent flex-based cell content from expanding past its table
             * column. Without an explicit zero minimum, long document names
             * can paint underneath the next column's type badge. */
            .admin-documents-page .fi-ta-cell-document-details > .fi-ta-col,
            .admin-documents-page .fi-ta-cell-document-type > .fi-ta-col,
            .admin-documents-page .fi-ta-cell-subjects > .fi-ta-col,
            .admin-documents-page .fi-ta-cell-description > .fi-ta-col {
                min-width: 0;
                max-width: 100%;
            }

            .admin-documents-page .fi-ta-cell-document-details > .fi-ta-col > .flex,
            .admin-documents-page .fi-ta-cell-document-details > .fi-ta-col > .flex > div {
                min-width: 0;
                max-width: 100%;
            }

            /* Keep long Incoming details inside their table column. */
            .admin-documents-section-incoming .fi-ta-cell-subjects,
            .admin-documents-section-incoming .fi-ta-cell-subjects > .fi-ta-col,
            .admin-documents-section-incoming .fi-ta-cell-subjects > .fi-ta-col > div,
            .admin-documents-section-incoming .fi-ta-cell-subjects > .fi-ta-col > div > span {
                min-width: 0 !important;
                max-width: 100%;
                overflow-wrap: anywhere;
                word-break: break-word;
                white-space: normal !important;
            }

            .admin-documents-section-incoming .fi-ta-cell-subjects {
                overflow: hidden;
            }

            .admin-documents-section-incoming .fi-ta-cell-subjects > .fi-ta-col {
                overflow: hidden;
            }

            .admin-documents-section-returned .fi-ta-cell-subjects,
            .admin-documents-section-returned .fi-ta-cell-subjects > .fi-ta-col,
            .admin-documents-section-returned .fi-ta-cell-subjects > .fi-ta-col > div,
            .admin-documents-section-returned .fi-ta-cell-subjects > .fi-ta-col > div > span,
            .admin-documents-section-returned .fi-ta-cell-returned-details,
            .admin-documents-section-returned .fi-ta-cell-returned-details > .fi-ta-col,
            .admin-documents-section-returned .fi-ta-cell-returned-details > .fi-ta-col > div,
            .admin-documents-section-returned .fi-ta-cell-action-type,
            .admin-documents-section-returned .fi-ta-cell-action-type > .fi-ta-col,
            .admin-documents-section-returned .fi-ta-cell-action-type > .fi-ta-col > div,
            .admin-documents-section-returned .fi-ta-cell-return-remarks,
            .admin-documents-section-returned .fi-ta-cell-return-remarks > .fi-ta-col {
                min-width: 0 !important;
                max-width: 100%;
                overflow-wrap: anywhere;
                word-break: break-word;
                white-space: normal !important;
            }

            .admin-documents-section-returned .fi-ta-cell-subjects,
            .admin-documents-section-returned .fi-ta-cell-returned-details,
            .admin-documents-section-returned .fi-ta-cell-action-type,
            .admin-documents-section-returned .fi-ta-cell-return-remarks {
                overflow: hidden;
            }

            .admin-documents-page .fi-ta-table td:has(> .fi-ta-actions) {
                padding-left: 0.75rem;
                padding-right: 0.75rem;
                white-space: nowrap;
            }

            /* Add a little more breathing room between the evenly sized
             * columns in the Completed and Rejected tables. */
            .admin-documents-section-completed .fi-ta-table th,
            .admin-documents-section-completed .fi-ta-table td,
            .admin-documents-section-rejected .fi-ta-table th,
            .admin-documents-section-rejected .fi-ta-table td {
                padding-left: 0.75rem !important;
                padding-right: 0.75rem !important;
            }

            .admin-documents-page .rejection-reason-cell {
                padding-inline: 0.75rem;
                text-align: center;
            }

            .admin-documents-page .rejection-reason-cell > .fi-ta-col {
                justify-content: center;
                text-align: center;
                min-width: 0;
                overflow-wrap: anywhere;
                white-space: normal;
            }

            .admin-documents-page .outgoing-date-cell .fi-ta-placeholder {
                font-size: 0.75rem;
                line-height: 1rem;
            }

            /* Keep long outgoing destinations and return details inside their
             * fixed table columns instead of painting over adjacent cells. */
            .admin-documents-section-outgoing .fi-ta-cell-sent-details,
            .admin-documents-section-outgoing .fi-ta-cell-returned-details,
            .admin-documents-section-outgoing .fi-ta-cell-created-at,
            .admin-documents-section-outgoing .fi-ta-cell-outgoing-date,
            .admin-documents-section-outgoing .fi-ta-cell-sent-details > .fi-ta-col,
            .admin-documents-section-outgoing .fi-ta-cell-returned-details > .fi-ta-col,
            .admin-documents-section-outgoing .fi-ta-cell-created-at > .fi-ta-col,
            .admin-documents-section-outgoing .fi-ta-cell-outgoing-date > .fi-ta-col,
            .admin-documents-section-outgoing .fi-ta-cell-sent-details > .fi-ta-col > div,
            .admin-documents-section-outgoing .fi-ta-cell-returned-details > .fi-ta-col > div,
            .admin-documents-section-outgoing .fi-ta-cell-created-at > .fi-ta-col > div,
            .admin-documents-section-outgoing .fi-ta-cell-outgoing-date > .fi-ta-col > div {
                min-width: 0 !important;
                max-width: 100%;
                overflow: visible;
            }

            .admin-documents-section-outgoing .fi-ta-cell-outgoing-date,
            .admin-documents-section-outgoing .fi-ta-cell-outgoing-date > .fi-ta-col,
            .admin-documents-section-outgoing .fi-ta-cell-outgoing-date > .fi-ta-col > div {
                overflow: visible;
                white-space: normal;
                overflow-wrap: anywhere;
                word-break: break-word;
            }

            .admin-documents-section-outgoing .fi-ta-cell-sent-details span,
            .admin-documents-section-outgoing .fi-ta-cell-returned-details span,
            .admin-documents-section-outgoing .fi-ta-cell-created-at span,
            .admin-documents-section-outgoing .fi-ta-cell-outgoing-date span {
                min-width: 0;
                max-width: 100%;
                overflow-wrap: anywhere;
                word-break: break-word;
                white-space: normal;
            }

            /* Preserve the outgoing table's readable column widths on
             * smaller screens. The table scrolls horizontally instead of
             * compressing its columns into overlapping content. */
            .admin-documents-section-outgoing .fi-ta-content {
                overflow-x: auto;
            }

            .admin-documents-section-outgoing .fi-ta-table {
                min-width: 1100px;
                table-layout: fixed;
            }

            .admin-documents-page .fi-ta-table td:has(> .fi-ta-actions) > .fi-ta-actions {
                display: flex !important;
                flex-wrap: nowrap !important;
                align-items: center !important;
                width: 100%;
                margin-left: 0;
                justify-content: center !important;
                gap: 0.25rem;
                white-space: nowrap;
            }

            /* Keep the ACTION label and its controls on the same center line
             * instead of leaving the label at the cell's left edge. */
            .admin-documents-page .fi-ta-table > thead > tr:last-child > th:last-child {
                text-align: center !important;
            }

            .admin-documents-page .fi-ta-table > thead > tr:last-child > th:last-child > div {
                justify-content: center !important;
                text-align: center !important;
            }

            .admin-documents-page .fi-ta-table td:has(> .fi-ta-actions) > .fi-ta-actions > * {
                width: auto !important;
                min-width: 0 !important;
                flex: 0 0 auto !important;
                flex-shrink: 0 !important;
                margin: 0 !important;
            }

            .admin-documents-page .fi-ta-table th {
                font-size: 0.75rem;
                font-weight: 700;
                text-transform: uppercase;
            }

            .admin-documents-page .fi-ta-table tbody tr:not(.fi-ta-group-header-row) {
                cursor: pointer;
                transition: background-color 150ms ease-in-out;
            }

            .admin-documents-page .fi-ta-table tbody tr:not(.fi-ta-group-header-row):hover {
                background-color: rgb(239 246 255);
            }

            .admin-documents-page .fi-ta-table tbody tr.document-highlighted > td {
                background-color: rgb(243 244 246) !important;
            }

            .admin-documents-page .fi-ta-group-heading {
                font-size: 0.6875rem;
                font-weight: 600;
            }

            .dark .admin-documents-page .fi-ta-ctn,
            .dark .admin-documents-page .fi-ta-header,
            .dark .admin-documents-page .fi-ta-content,
            .dark .admin-documents-page .fi-ta-footer {
                border-color: rgb(75 85 99);
                background-color: transparent;
            }

            .dark .admin-documents-page .fi-ta-table tbody tr {
                border-color: rgb(75 85 99);
            }

            .dark .admin-documents-page .fi-ta-table,
            .dark .admin-documents-page .fi-ta-table thead,
            .dark .admin-documents-page .fi-ta-table tbody,
            .dark .admin-documents-page .fi-ta-table tfoot,
            .dark .admin-documents-page .fi-ta-table tbody tr {
                background-color: transparent !important;
            }

            .dark .admin-documents-page .fi-ta-table thead tr > th,
            .dark .admin-documents-page .fi-ta-table tbody tr > td,
            .dark .admin-documents-page .fi-ta-table tfoot tr > td {
                border-color: rgb(75 85 99);
                background-color: transparent !important;
                color: rgb(229 231 235);
            }

            .dark .admin-documents-page .fi-ta-table thead tr > th {
                background-color: transparent !important;
            }

            .dark .admin-documents-page .fi-ta-table tbody tr:hover > td {
                background-color: rgb(255 255 255 / 0.05) !important;
            }

            .dark .admin-documents-page .fi-ta-table tbody tr.document-highlighted > td {
                background-color: transparent !important;
            }

            .dark .admin-documents-page .fi-ta-table tbody tr.fi-ta-group-header-row > td {
                background-color: transparent !important;
            }

            /* Gmail-style document state: unopened rows use the same shade as
             * a selected conversation and bold their contents. */
            .admin-documents-page .fi-ta-table tbody tr:not(.document-unread) > td {
                background-color: #ffffff !important;
            }

            .admin-documents-page .fi-ta-table tbody tr.document-unread > td {
                background-color: #f0f1ff !important;
            }

            .admin-documents-page .fi-ta-table tbody tr.document-unread:hover > td {
                background-color: #f0f1ff !important;
            }

            .admin-documents-page .fi-ta-table tbody tr.document-unread > td:first-child {
                border-left: 3px solid #6366f1;
            }

            .admin-documents-page .fi-ta-table tbody tr.document-unread > td,
            .admin-documents-page .fi-ta-table tbody tr.document-unread > td * {
                font-weight: 700 !important;
            }

            .dark .admin-documents-page .fi-ta-table tbody tr:not(.document-unread) > td {
                background-color: rgb(17 24 39) !important;
            }

            .dark .admin-documents-page .fi-ta-table tbody tr.document-unread > td {
                background-color: #25253d !important;
            }

            .dark .admin-documents-page .fi-ta-table tbody tr.document-unread:hover > td {
                background-color: #25253d !important;
            }
        </style>

        @if ($showAcceptedModal)
            <div wire:click="redirectToIncoming" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/45 p-4" role="dialog" aria-modal="true" aria-labelledby="document-accepted-title">
                <div wire:click.stop class="w-full max-w-md rounded-2xl bg-white px-7 py-8 text-center shadow-2xl dark:bg-gray-900">
                    <div class="mx-auto flex h-20 w-20 items-center justify-center rounded-full bg-indigo-50 dark:bg-indigo-500/10">
                        <div class="flex h-14 w-14 items-center justify-center rounded-full text-white shadow-lg" style="background: linear-gradient(135deg, #6366F1 0%, #4F46E5 100%);">
                            <svg class="h-8 w-8" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m5 12 4 4L19 7" />
                            </svg>
                        </div>
                    </div>
                    <h2 id="document-accepted-title" class="mt-6 text-xl font-bold text-gray-900 dark:text-white">Document Accepted Successfully</h2>
                    <p class="mt-2 text-sm leading-6 text-gray-500 dark:text-gray-400">
                        The document uploaded by
                        <span class="font-semibold text-gray-700 dark:text-gray-200">{{ $acceptedDocumentUploader ?? 'the user' }}</span>
                        has been accepted and is now available in Incoming documents.
                    </p>
                    <button type="button" wire:click="redirectToIncoming" class="mt-7 w-full rounded-lg bg-blue-50 px-4 py-3 text-sm font-semibold text-gray-600 transition hover:bg-blue-100 dark:bg-blue-500/10 dark:text-gray-200 dark:hover:bg-blue-500/20">Close</button>
                </div>
            </div>
        @endif

        @if ($qrCodeSvg)
            <div wire:click.self="closeQrCode" x-data class="fixed inset-0 z-[100] flex items-center justify-center bg-slate-950/50 p-4" role="dialog" aria-modal="true" aria-labelledby="qr-code-title">
                <div class="w-full max-w-md rounded-2xl bg-white p-6 text-center shadow-2xl dark:bg-gray-900">
                    <div class="flex items-center justify-between">
                        <h2 id="qr-code-title" class="text-lg font-bold text-gray-900 dark:text-white">Document QR Code</h2>
                        <button type="button" wire:click="closeQrCode" class="rounded-md p-2 text-gray-500 transition hover:bg-gray-100 hover:text-gray-800 dark:text-gray-300 dark:hover:bg-white/10 dark:hover:text-white" aria-label="Close QR code"><span class="text-xl leading-none">&times;</span></button>
                    </div>
                    <div x-ref="qrCode" class="mx-auto mt-5 flex h-64 w-64 items-center justify-center overflow-hidden rounded-lg border border-gray-200 bg-white p-2 dark:border-gray-600">{!! $qrCodeSvg !!}</div>
                    <p class="mt-4 text-sm text-gray-600 dark:text-gray-300">
                        Scan this code on the public Track page to view the document status and details.
                    </p>
                    <div class="mt-5 flex justify-center">
                        <button
                            type="button"
                            x-on:click="
                                const svg = $refs.qrCode.querySelector('svg');
                                if (!svg) return;
                                const svgSource = new XMLSerializer().serializeToString(svg);
                                const svgBlob = new Blob([svgSource], { type: 'image/svg+xml;charset=utf-8' });
                                const svgUrl = URL.createObjectURL(svgBlob);
                                const image = new Image();
                                image.onload = () => {
                                    const viewBox = svg.getAttribute('viewBox')?.split(/\s+/).map(Number) ?? [];
                                    const width = Number.isFinite(viewBox[2]) && viewBox[2] > 0 ? viewBox[2] : 1024;
                                    const height = Number.isFinite(viewBox[3]) && viewBox[3] > 0 ? viewBox[3] : width;
                                    const canvas = document.createElement('canvas');
                                    canvas.width = width;
                                    canvas.height = height;
                                    const context = canvas.getContext('2d');
                                    context.fillStyle = '#ffffff';
                                    context.fillRect(0, 0, width, height);
                                    context.drawImage(image, 0, 0, width, height);
                                    URL.revokeObjectURL(svgUrl);
                                    canvas.toBlob((jpegBlob) => {
                                        if (!jpegBlob) return;
                                        const downloadUrl = URL.createObjectURL(jpegBlob);
                                        const link = document.createElement('a');
                                        link.href = downloadUrl;
                                        link.download = @js($qrCodeDocumentName . ' QR code.jpg');
                                        document.body.appendChild(link);
                                        link.click();
                                        link.remove();
                                        URL.revokeObjectURL(downloadUrl);
                                    }, 'image/jpeg', 0.95);
                                };
                                image.onerror = () => URL.revokeObjectURL(svgUrl);
                                image.src = svgUrl;
                            "
                            class="flex min-w-0 items-center justify-center gap-1.5 rounded-lg bg-[#0F172A] px-2 py-2.5 text-xs font-semibold text-white transition hover:bg-slate-700"
                        >
                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0 4-4m-4 4-4-4M5 18v3h14v-3" />
                            </svg>
                            <span class="truncate">Download QR</span>
                        </button>
                    </div>
                </div>
            </div>
        @endif
    </div>

    <script>
        document.addEventListener('click', (event) => {
            const clickedMenu = event.target.closest('.document-options-menu');

            document.querySelectorAll('.document-options-menu[open]').forEach((menu) => {
                if (menu !== clickedMenu) {
                    menu.removeAttribute('open');
                }
            });
        });
    </script>

    <x-filament-actions::modals />
</x-filament-panels::page>

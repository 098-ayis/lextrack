<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Services\DocumentSpreadsheetService;
use App\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class DocumentExportController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $section = $this->normalizeSection($request->query('section'));
        $search = $this->normalizeString($request->query('search'));
        $typeFilter = $this->normalizeString($request->query('type'));
        $actionTypeFilter = $this->normalizeString($request->query('action'));
        $officeUnitFilter = $this->normalizeString($request->query('office'));
        $dateFilter = $this->normalizeDate($request->query('date'));

        try {
            $status = match ($section) {
                'pending' => 'pending',
                'incoming' => 'in_progress',
                'outgoing' => 'outgoing',
                'returned' => 'returned',
                'completed' => 'completed',
                'rejected' => 'rejected',
                'archived' => 'archived',
            };

            $documents = Document::query()
                ->with(['user', 'documentType', 'officeUnit', 'actionType'])
                ->where('status', $status)
                ->when($search !== '', function ($query) use ($search): void {
                    $likeSearch = "%{$search}%";

                    $query->where(function ($query) use ($likeSearch): void {
                        $query
                            ->where('lao_number', 'like', $likeSearch)
                            ->orWhere('office_unit', 'like', $likeSearch)
                            ->orWhere('particulars', 'like', $likeSearch);
                    });
                })
                ->when($typeFilter !== '', function ($query) use ($typeFilter): void {
                    $query->forDocumentType($typeFilter);
                })
                ->when($actionTypeFilter !== '', function ($query) use ($actionTypeFilter): void {
                    $query->forActionType($actionTypeFilter);
                })
                ->when($officeUnitFilter !== '', function ($query) use ($officeUnitFilter): void {
                    $query->forOfficeUnit($officeUnitFilter);
                })
                ->when($dateFilter !== '', function ($query) use ($dateFilter): void {
                    $query->whereDate('created_at', $dateFilter);
                })
                ->latest('updated_at')
                ->latest('document_id')
                ->get();

            $sectionLabel = $section === 'completed' ? 'For Release' : ucfirst($section);
            $xlsx = $this->buildSpreadsheet($documents, $sectionLabel);
        } catch (Throwable $exception) {
            Log::error('Document export failed.', [
                'section' => $section,
                'search' => $search,
                'type' => $typeFilter,
                'action' => $actionTypeFilter,
                'office' => $officeUnitFilter,
                'date' => $dateFilter,
                'exception' => $exception,
            ]);

            return response()->json([
                'message' => 'The document export could not be generated. Please try again.',
            ], 500);
        }

        app(AuditLogService::class)->record(
            'Report exported',
            'Document report exported.',
        );

        return response()->streamDownload(
            static function () use ($xlsx): void {
                echo $xlsx;
            },
            'documents-'.now()->format('Y-m-d').'.xlsx',
            [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'no-store, no-cache, must-revalidate',
            ],
        );
    }

    private function buildSpreadsheet(Collection $documents, string $sectionLabel): string
    {
        $rows = collect();
        foreach ($documents as $index => $document) {
            $type = $document->document_type_label ?? 'Unknown';
            $status = $document->statusLabel();
            $action = $document->action_type_label ?? '—';

            $rows->push([
                $index + 1,
                $document->lao_number,
                $document->office_unit_label,
                $document->particulars,
                $type,
                $document->user?->historical_display_name ?? '—',
                $this->formatDate($document->created_at) ?? '—',
                $action,
                $status,
                $this->formatDate($document->outgoing_date) ?? '—',
                $document->sent_to ?? '—',
                $this->formatDate($document->sent_date) ?? '—',
                $this->formatDate($document->updated_at) ?? '—',
            ]);
        }

        return app(DocumentSpreadsheetService::class)->build($rows, $sectionLabel);
    }

    private function normalizeSection(mixed $section): string
    {
        return is_string($section) && in_array($section, [
            'pending',
            'incoming',
            'outgoing',
            'returned',
            'completed',
            'rejected',
            'archived',
        ], true) ? $section : 'incoming';
    }

    private function normalizeString(mixed $value): string
    {
        return is_string($value) ? trim($value) : '';
    }

    private function normalizeDate(mixed $value): string
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return '';
        }

        try {
            $date = Carbon::createFromFormat('!Y-m-d', $value);
        } catch (Throwable) {
            return '';
        }

        return $date !== false && $date->format('Y-m-d') === $value ? $value : '';
    }

    private function formatDate(mixed $value): ?string
    {
        return $value ? Carbon::parse($value)->format('F d, Y') : null;
    }
}

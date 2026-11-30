<?php

namespace App\Filament\Client\Pages;

use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Page;
use Filament\Schemas\Schema; 
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\DocumentTransmittal;
use App\Models\DocumentType;
use App\Models\OfficeUnit;
use App\Services\AdminDocumentNotificationService;
use App\Services\SystemSettingService;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Illuminate\Support\Facades\RateLimiter;

class Upload extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-arrow-up-tray';

    protected string $view = 'filament.client.pages.upload';
    
    protected static ?string $navigationLabel = 'Submit';
    
    protected static ?string $title = 'Submit Document';

    public function getHeading(): string
    {
        return '';
    }

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill();
    }

    public function form(Schema $form): Schema
    {
        return $form
            ->schema([
                Textarea::make('description')
                    ->label('Document Subject')
                    ->placeholder('Please explain what you need this document for...')
                    ->rows(2)
                    ->maxLength(200)
                    ->live()
                    ->afterStateUpdated(function (Set $set, ?string $state): void {
                        $normalizedState = filled($state) ? Str::ucfirst($state) : $state;

                        if ($normalizedState !== $state) {
                            $set('description', $normalizedState);
                        }
                    })
                    ->helperText(fn (?string $state): HtmlString => new HtmlString(
                        '<span class="client-document-subject-counter" style="display: block; width: 100%; margin-left: auto; text-align: right; font-size: 0.75rem; line-height: 1rem;">' .
                        mb_strlen($state ?? '') .
                        '/200 characters</span>'
                    ))
                    ->extraFieldWrapperAttributes(['class' => 'client-document-subject-field'])
                    ->columnSpan('full')
                    ->required(),

                Select::make('office_unit_id')
                    ->label('Office From')
                    ->options(fn () => OfficeUnit::query()
                        ->orderBy('name')
                        ->pluck('name', 'office_unit_id')
                        ->toArray())
                    ->searchable()
                    ->preload()
                    ->live()
                    ->required(),

                TextInput::make('office_unit')
                    ->label('Other Office / Unit')
                    ->placeholder('Enter the office or unit')
                    ->maxLength(255)
                    ->visible(fn (Get $get): bool => OfficeUnit::query()
                        ->whereKey($get('office_unit_id'))
                        ->where('allows_custom_value', true)
                        ->exists())
                    ->required(fn (Get $get): bool => OfficeUnit::query()
                        ->whereKey($get('office_unit_id'))
                        ->where('allows_custom_value', true)
                        ->exists()),

                Select::make('document_type_id')
                    ->label('Document Type')
                    ->options(fn () => DocumentType::query()
                        ->orderBy('type_name')
                        ->pluck('type_name', 'type_id')
                        ->toArray())
                    ->searchable()
                    ->preload()
                    ->live()
                    ->required(),

                TextInput::make('document_type')
                    ->label('Other Document Type')
                    ->placeholder('Enter the document type')
                    ->maxLength(255)
                    ->visible(fn (Get $get): bool => DocumentType::query()
                        ->whereKey($get('document_type_id'))
                        ->where('allows_custom_value', true)
                        ->exists())
                    ->required(fn (Get $get): bool => DocumentType::query()
                        ->whereKey($get('document_type_id'))
                        ->where('allows_custom_value', true)
                        ->exists()),
                    
                FileUpload::make('transmittal')
                    ->label('Transmittal/Endorsement')
                    ->storeFiles(false)
                    ->extraFieldWrapperAttributes(['data-upload-field' => 'transmittal'])
                    ->panelLayout('compact')
                    ->maxFiles(1)
                    ->removeUploadedFileButtonPosition('right')
                    ->acceptedFileTypes([
                        'application/pdf',
                        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                    ])
                    ->maxSize(app(SystemSettingService::class)->uploadSizeLimitKb())
                    ->validationAttribute('transmittal/endorsement file')
                    ->validationMessages([
                        'required' => 'Please select a transmittal/endorsement file before submitting.',
                        'mimetypes' => 'This file type is not supported. Please upload a PDF or DOCX file.',
                        'max' => 'The transmittal/endorsement file is too large. Please choose a file up to '.app(SystemSettingService::class)->uploadSizeLimitMb().' MB.',
                        'file' => 'The selected transmittal/endorsement file could not be uploaded. Please choose a valid file.',
                    ])
                    ->disk('local')
                    ->directory('client-transmittals')
                    ->preserveFilenames()
                    ->helperText(fn (): string => 'Accepted files: PDF or DOCX. Upload 1 file, maximum '.app(SystemSettingService::class)->uploadSizeLimitMb().' MB.')
                    ->columnSpan('full')
                    ->required(),

                FileUpload::make('file_path')
                    ->label('Document File/s')
                    ->multiple()
                    ->appendFiles()
                    ->storeFiles(false)
                    ->extraFieldWrapperAttributes(['data-upload-field' => 'file_path'])
                    ->panelLayout('compact')
                    ->maxFiles(5)
                    ->removeUploadedFileButtonPosition('right')
                    ->acceptedFileTypes([
                        'application/pdf',
                        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                    ])
                    ->maxSize(app(SystemSettingService::class)->uploadSizeLimitKb())
                    ->validationAttribute('document file/s')
                    ->validationMessages([
                        'required' => 'Please select at least one document file before submitting.',
                        'mimetypes' => 'This file type is not supported. Please upload a PDF or DOCX file.',
                        'max' => 'A document file is too large. Please choose a file up to '.app(SystemSettingService::class)->uploadSizeLimitMb().' MB.',
                        'file' => 'A selected document file could not be uploaded. Please choose a valid file.',
                    ])
                    ->disk('local')
                    ->directory('client-documents')
                    ->preserveFilenames()
                    ->helperText(fn (): string => 'Accepted files: PDF or DOCX. Upload up to 5 files, maximum '.app(SystemSettingService::class)->uploadSizeLimitMb().' MB each.')
                    ->columnSpan('full')
                    ->required(),
                            ])
                            ->columns(2)
                            ->statePath('data');
                    }

    public function submit(): void
    {
        $data = $this->form->getState();
        $data['description'] = Str::ucfirst(trim((string) ($data['description'] ?? '')));
        $userId = auth()->id();

        $key = 'document-submit:' . $userId;

        if (RateLimiter::tooManyAttempts($key, 3)) {
            $seconds = RateLimiter::availableIn($key);

            Notification::make()
                ->title('Too many submission attempts')
                ->body("You have reached the submission limit. Please try again in {$seconds} seconds.")
                ->warning()
                ->send();

            return;
        }

        RateLimiter::hit($key, 60);

        $uploadedFiles = $this->normalizeUploadedFiles($data['file_path'] ?? null);
        $transmittalFiles = $this->normalizeUploadedFiles($data['transmittal'] ?? null);

        if (count($uploadedFiles) > 5 || count($transmittalFiles) > 1) {
            Notification::make()
                ->danger()
                ->title('Too many files')
                ->body('You can upload up to 5 document files and only 1 transmittal/endorsement file.')
                ->send();

            return;
        }

        if ($uploadedFiles === []) {
            Notification::make()
                ->danger()
                ->title('Document file/s required')
                ->body('Please select at least one document file before submitting.')
                ->send();

            return;
        }

        if ($transmittalFiles === []) {
            Notification::make()
                ->danger()
                ->title('Transmittal/endorsement file required')
                ->body('Please select a transmittal/endorsement file before submitting.')
                ->send();

            return;
        }

        $uploads = $this->inspectUploadedFiles($uploadedFiles);
        $transmittalUploads = $this->inspectUploadedFiles($transmittalFiles);

        if (count($uploads) !== count($uploadedFiles)) {
            $this->cleanupUploads([...$uploads, ...$transmittalUploads]);

            Notification::make()
                ->danger()
                ->title('Upload could not be verified')
                ->body('One or more document files could not be read. Please select the files again and try again.')
                ->send();

            return;
        }

        if (count($transmittalUploads) !== count($transmittalFiles)) {
            $this->cleanupUploads([...$uploads, ...$transmittalUploads]);

            Notification::make()
                ->danger()
                ->title('Transmittal/endorsement could not be verified')
                ->body('One or more transmittal/endorsement files could not be read. Please select the files again and try again.')
                ->send();

            return;
        }

        $transmittalHashes = array_column($transmittalUploads, 'hash');
        $existingTransmittalHashes = DocumentTransmittal::query()
            ->whereIn('file_hash', $transmittalHashes)
            ->pluck('file_hash')
            ->all();
        $duplicateTransmittalNames = $this->duplicateUploadNames(
            $transmittalFiles,
            $transmittalUploads,
            $existingTransmittalHashes,
        );

        if ($duplicateTransmittalNames !== []) {
            $this->cleanupUploads([...$uploads, ...$transmittalUploads]);

            $this->dispatch(
                'duplicate-files-detected',
                field: 'transmittal',
                names: $duplicateTransmittalNames,
            );

            Notification::make()
                ->danger()
                ->title('Duplicate transmittal/endorsement detected')
                ->body('Duplicate file(s): ' . implode(', ', $duplicateTransmittalNames) . '. Please choose different files.')
                ->send();

            return;
        }

        $officeUnitRecord = OfficeUnit::query()->findOrFail($data['office_unit_id']);
        $documentTypeRecord = DocumentType::query()->findOrFail($data['document_type_id']);
        $officeUnit = $officeUnitRecord->allows_custom_value
            ? trim((string) ($data['office_unit'] ?? ''))
            : $officeUnitRecord->name;
        $documentType = $documentTypeRecord->allows_custom_value
            ? trim((string) ($data['document_type'] ?? ''))
            : $documentTypeRecord->type_name;
        $fileHashes = array_column($uploads, 'hash');
        $existingDocumentHashes = DocumentVersion::query()
            ->where('user_id', $userId)
            ->whereIn('file_hash', $fileHashes)
            ->pluck('file_hash')
            ->all();
        $duplicateDocumentNames = $this->duplicateUploadNames(
            $uploadedFiles,
            $uploads,
            $existingDocumentHashes,
        );

        if ($duplicateDocumentNames !== []) {
            $this->cleanupUploads([...$uploads, ...$transmittalUploads]);
            $this->notifyDuplicateDocument($duplicateDocumentNames);

            $this->dispatch(
                'duplicate-files-detected',
                field: 'file_path',
                names: $duplicateDocumentNames,
            );

            return;
        }

        $submissionKey = (string) Str::ulid();
        $filePaths = [];

        foreach ($uploadedFiles as $index => $uploadedFile) {
            $filePath = $this->storeUpload(
                $uploadedFile,
                $uploads[$index],
                'client-documents/' . $submissionKey . '/documents/' . ($index + 1),
            );

            if ($filePath === null) {
                $this->cleanupUploads([...$uploads, ...$transmittalUploads]);

                Notification::make()
                    ->danger()
                    ->title('Upload could not be stored')
                    ->body('One or more document files could not be saved. Please try again.')
                    ->send();

                return;
            }

            $filePaths[] = $filePath;
        }

        $transmittalPaths = [];

        foreach ($transmittalFiles as $index => $transmittalFile) {
            $transmittalPath = $this->storeUpload(
                $transmittalFile,
                $transmittalUploads[$index],
                'client-transmittals/' . $submissionKey,
            );

            if ($transmittalPath === null) {
                $this->cleanupUploads([...$uploads, ...$transmittalUploads]);

                Notification::make()
                    ->danger()
                    ->title('Transmittal/endorsement could not be stored')
                    ->body('One or more transmittal/endorsement files could not be saved. Please try again.')
                    ->send();

                return;
            }

            $transmittalPaths[] = $transmittalPath;
        }

        try {
            $documents = DB::transaction(function () use ($data, $officeUnitRecord, $documentTypeRecord, $officeUnit, $documentType, $uploadedFiles, $transmittalFiles, $filePaths, $transmittalPaths, $uploads, $transmittalUploads, $userId): array {
                $transmittalPath = $transmittalPaths[0] ?? null;
                $document = Document::create([
                    'user_id' => $userId,
                    'particulars' => null,
                    'description' => $data['description'],
                    'document_name' => $this->uploadedFileName($uploadedFiles[0] ?? null, $filePaths[0] ?? ''),
                    'office_unit_id' => $officeUnitRecord->office_unit_id,
                    'office_unit' => $officeUnit,
                    'document_type_id' => $documentTypeRecord->type_id,
                    'document_type' => $documentType,
                    'status' => 'pending',
                ]);

                if ($transmittalPath !== null) {
                    DocumentTransmittal::create([
                        'document_id' => $document->document_id,
                        'user_id' => $userId,
                        'file_path' => $transmittalPath,
                        'file_disk' => $transmittalUploads[0]['disk'] ?? 'local',
                        'original_filename' => $this->uploadedFileName(
                            $transmittalFiles[0] ?? null,
                            $transmittalPath
                        ),
                        'file_hash' => $transmittalUploads[0]['hash'],
                    ]);
                }

                foreach ($filePaths as $index => $filePath) {
                    DocumentVersion::create([
                        'user_id' => $userId,
                        'document_id' => $document->document_id,
                        'version_number' => (string) ($index + 1),
                        'file_path' => $filePath,
                        'file_disk' => $uploads[$index]['disk'] ?? 'local',
                        'original_filename' => $this->uploadedFileName(
                            $uploadedFiles[$index] ?? null,
                            $filePath
                        ),
                        'file_hash' => $uploads[$index]['hash'],
                        'source' => 'client',
                    ]);
                }

                return [$document];
            });
        } catch (QueryException $exception) {
            if (! $this->isFileHashUniqueViolation($exception)) {
                throw $exception;
            }

            $this->cleanupUploads([...$uploads, ...$transmittalUploads]);
            $this->notifyDuplicateDocument();

            return;
        }

        app(AdminDocumentNotificationService::class)
            ->notifyDocumentSubmitted($documents[0]);

        Notification::make()
            ->title('Document submitted successfully!')
            ->success()
            ->send();

        $this->form->fill();
    }

    /**
     * Keep the upload workflow compatible with a single value while the
     * FileUpload fields accept multiple files.
     *
     * @return list<mixed>
     */
    private function normalizeUploadedFiles(mixed $files): array
    {
        if ($files === null || $files === '') {
            return [];
        }

        return array_values(is_array($files) ? $files : [$files]);
    }

    /**
     * @param list<mixed> $files
     * @return list<array{hash: string, temporary: bool, disk: ?string, stored_path: ?string}>
     */
    private function inspectUploadedFiles(array $files): array
    {
        $uploads = [];

        foreach ($files as $file) {
            $upload = $this->inspectUploadedFile($file);

            if ($upload !== null) {
                $uploads[] = $upload;
            }
        }

        return $uploads;
    }

    /**
     * Resolve the actual uploaded contents regardless of whether Filament has
     * left the value temporary or has already stored it on a configured disk.
     *
     * @return array{hash: string, temporary: bool, disk: ?string, stored_path: ?string}|null
     */
    private function inspectUploadedFile(mixed $file): ?array
    {
        $realPath = null;
        $temporary = false;
        $diskName = null;
        $storedPath = null;

        if ($file instanceof TemporaryUploadedFile || $file instanceof UploadedFile) {
            $realPath = $file->getRealPath();

            if (! is_string($realPath) || ! is_file($realPath)) {
                $fallbackPath = $file->getPathname();

                if (is_string($fallbackPath) && is_file($fallbackPath)) {
                    $realPath = $fallbackPath;
                }
            }

            $temporary = $file instanceof TemporaryUploadedFile;
        } elseif (is_string($file) && $file !== '') {
            foreach (['local', 'public'] as $candidateDisk) {
                $disk = Storage::disk($candidateDisk);

                if (! $disk->exists($file)) {
                    continue;
                }

                try {
                    $candidatePath = $disk->path($file);
                } catch (\Throwable) {
                    continue;
                }

                if (is_file($candidatePath)) {
                    $realPath = $candidatePath;
                    $diskName = $candidateDisk;
                    $storedPath = $file;

                    break;
                }
            }
        }

        if (! is_string($realPath) || ! is_file($realPath)) {
            return null;
        }

        $fileHash = hash_file('sha256', $realPath);

        if (! is_string($fileHash)) {
            return null;
        }

        return [
            'hash' => $fileHash,
            'temporary' => $temporary,
            'disk' => $diskName,
            'stored_path' => $storedPath,
        ];
    }

    /**
     * Store a newly uploaded file while preserving files that Filament has
     * already stored on the configured disk.
     *
     * @param array{hash: string, temporary: bool, disk: ?string, stored_path: ?string} $upload
     */
    private function storeUpload(mixed $file, array &$upload, string $directory): ?string
    {
        if ($file instanceof TemporaryUploadedFile || $file instanceof UploadedFile) {
            $originalName = $this->uploadedFileName($file, '');

            if ($originalName === '') {
                return null;
            }

            $diskName = config('filesystems.document_disk', 'local');

            $filePath = $file->storeAs($directory, $originalName, $diskName);

            if (! is_string($filePath) || $filePath === '') {
                return null;
            }

            $upload['disk'] = $diskName;
            $upload['stored_path'] = $filePath;

            return $filePath;
        }

        return is_string($file) && $file !== '' ? $file : null;
    }

    private function uploadedFileName(mixed $file, string $storedPath): string
    {
        if ($file instanceof TemporaryUploadedFile || $file instanceof UploadedFile) {
            $originalName = basename(str_replace('\\', '/', $file->getClientOriginalName()));

            if ($originalName !== '') {
                return $originalName;
            }
        }

        return basename($storedPath);
    }

    /**
     * Find duplicate files both within the current selection and against
     * hashes that already exist in the database.
     *
     * @param list<mixed> $files
     * @param list<array{hash: string, temporary: bool, disk: ?string, stored_path: ?string}> $uploads
     * @param list<string> $existingHashes
     * @return list<string>
     */
    private function duplicateUploadNames(array $files, array $uploads, array $existingHashes): array
    {
        $existingHashes = array_fill_keys($existingHashes, true);
        $namesByHash = [];

        foreach ($uploads as $index => $upload) {
            $name = $this->uploadedFileName(
                $files[$index] ?? null,
                (string) ($upload['stored_path'] ?? ''),
            );

            $namesByHash[$upload['hash']][] = $name !== '' ? $name : 'Selected file';
        }

        $duplicateNames = [];

        foreach ($namesByHash as $hash => $names) {
            if (count($names) > 1 || isset($existingHashes[$hash])) {
                $duplicateNames = [...$duplicateNames, ...$names];
            }
        }

        return array_values(array_unique($duplicateNames));
    }

    /**
     * Remove a duplicate that Filament stored before submit, without deleting
     * a path already referenced by an existing document version.
     *
     * @param array{disk: ?string, stored_path: ?string} $upload
     */
    private function removeDuplicateUpload(array $upload): void
    {
        $diskName = $upload['disk'] ?? null;
        $storedPath = $upload['stored_path'] ?? null;

        if (! is_string($diskName) || ! is_string($storedPath) || $storedPath === '') {
            return;
        }

        DocumentVersion::removeUnreferencedUpload($storedPath, $diskName);
    }

    /**
     * @param list<array{disk: ?string, stored_path: ?string}> $uploads
     */
    private function cleanupUploads(array $uploads): void
    {
        foreach ($uploads as $upload) {
            $this->removeDuplicateUpload($upload);
        }
    }

    private function isFileHashUniqueViolation(QueryException $exception): bool
    {
        $sqlState = (string) ($exception->errorInfo[0] ?? $exception->getCode());
        $message = strtolower($exception->getMessage());

        return in_array($sqlState, ['23000', '23505'], true)
            && str_contains($message, 'file_hash');
    }

    /**
     * @param list<string> $duplicateNames
     */
    private function notifyDuplicateDocument(array $duplicateNames = []): void
    {
        Notification::make()
            ->danger()
            ->title('Duplicate document detected')
            ->body($duplicateNames === []
                ? 'Duplicate document detected. This exact file has already been uploaded. Please check your previous submissions or select another file.'
                : 'Duplicate file(s): ' . implode(', ', $duplicateNames) . '. Please select different files.')
            ->send();
    }
    
    public function clearForm(): void
    {
        $this->form->fill();
    }
}

<?php

namespace App\Filament\Pages;

use App\Filament\Pages\Files\UploadedFiles;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Number;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use UnitEnum;

/**
 * @phpstan-import-type UploadedFileRecord from UploadedFiles
 */
class ManageFiles extends Page implements HasTable
{
    use InteractsWithTable;

    private const UPLOAD_DIRECTORY = 'uploads';

    private const FOLDERS = [
        self::UPLOAD_DIRECTORY => 'Tải lên ở đây',
        'questions' => 'Câu hỏi',
        'lessons' => 'Bài học',
        'courses' => 'Ảnh bìa khóa học',
        'avatars' => 'Ảnh đại diện',
    ];

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFolderOpen;

    protected static string|UnitEnum|null $navigationGroup = 'Nội dung học';

    protected static ?int $navigationSort = 4;

    protected static ?string $navigationLabel = 'Tệp tải lên';

    protected static ?string $title = 'Tệp tải lên';

    protected static ?string $slug = 'files';

    public function content(Schema $schema): Schema
    {
        return $schema->components([EmbeddedTable::make()]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->records(function (?string $search, ?array $filters, ?string $sortColumn, ?string $sortDirection, int $page, int $recordsPerPage): LengthAwarePaginator {
                $folder = $filters['folder']['value'] ?? null;
                $usage = $filters['usage']['value'] ?? null;

                $files = UploadedFiles::all()
                    ->when(filled($search), fn (Collection $files): Collection => $files->filter(
                        fn (array $file): bool => Str::contains($file['name'], $search, ignoreCase: true),
                    ))
                    ->when(filled($folder), fn (Collection $files): Collection => $files->where('folder', $folder))
                    ->when(filled($usage), fn (Collection $files): Collection => $files->filter(
                        fn (array $file): bool => ($file['usages'] !== []) === ($usage === 'used'),
                    ))
                    ->when(filled($sortColumn), fn (Collection $files): Collection => $files->sortBy($sortColumn, descending: $sortDirection === 'desc'));

                return new LengthAwarePaginator($files->forPage($page, $recordsPerPage), $files->count(), $recordsPerPage, $page);
            })
            ->resolveSelectedRecordsUsing(fn (array $keys): Collection => UploadedFiles::all()->only($keys))
            ->columns([
                ImageColumn::make('url')
                    ->label('Xem')
                    ->imageHeight(56)
                    ->extraImgAttributes(['style' => 'background: white; object-fit: contain']),
                TextColumn::make('name')
                    ->label('Tên tệp')
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                TextColumn::make('folder')
                    ->label('Nơi lưu')
                    ->formatStateUsing(fn (string $state): string => self::FOLDERS[$state] ?? $state)
                    ->badge(),
                TextColumn::make('size')
                    ->label('Dung lượng')
                    ->formatStateUsing(fn (int $state): string => Number::fileSize($state))
                    ->sortable(),
                TextColumn::make('modified_at')
                    ->label('Cập nhật')
                    ->formatStateUsing(fn (int $state): string => now()->setTimestamp($state)->setTimezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i'))
                    ->sortable(),
                TextColumn::make('usages')
                    ->label('Đang dùng ở')
                    ->listWithLineBreaks()
                    ->limitList(2)
                    ->placeholder('Chưa dùng')
                    ->wrap(),
            ])
            ->filters([
                SelectFilter::make('folder')
                    ->label('Nơi lưu')
                    ->options(self::FOLDERS),
                SelectFilter::make('usage')
                    ->label('Tình trạng')
                    ->options(['used' => 'Đang dùng', 'unused' => 'Chưa dùng']),
            ])
            ->recordActions([
                Action::make('link')
                    ->label('Lấy link')
                    ->icon(Heroicon::OutlinedLink)
                    ->modalHeading('Link của tệp')
                    ->fillForm(fn (array $record): array => ['url' => $record['url']])
                    ->schema([
                        TextInput::make('url')
                            ->hiddenLabel()
                            ->readOnly()
                            // Copying by script only works over https, so the link is selected to be copied by hand.
                            ->extraInputAttributes(['onfocus' => 'this.select()']),
                    ])
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Đóng'),
                Action::make('delete')
                    ->label('Xóa')
                    ->icon(Heroicon::OutlinedTrash)
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('Xóa tệp')
                    ->modalDescription('Tệp đã xóa thì không lấy lại được.')
                    ->visible(fn (array $record): bool => $record['usages'] === [])
                    ->action(fn (array $record) => $this->deleteUnused([$record['path']])),
            ])
            ->toolbarActions([
                BulkAction::make('deleteSelected')
                    ->label('Xóa tệp đã chọn')
                    ->icon(Heroicon::OutlinedTrash)
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalDescription('Tệp đang được dùng sẽ được giữ lại. Tệp đã xóa thì không lấy lại được.')
                    ->action(fn (Collection $records) => $this->deleteUnused($records->pluck('path')->all()))
                    ->deselectRecordsAfterCompletion(),
            ])
            ->selectCurrentPageOnly()
            ->emptyStateHeading('Không có tệp nào');
    }

    /**
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('upload')
                ->label('Tải ảnh lên')
                ->icon(Heroicon::OutlinedArrowUpTray)
                ->modalSubmitActionLabel('Tải lên')
                ->schema([
                    FileUpload::make('files')
                        ->label('Ảnh PNG hoặc JPG, tối đa 2 MB mỗi ảnh')
                        ->multiple()
                        ->required()
                        ->image()
                        ->acceptedFileTypes(['image/png', 'image/jpeg'])
                        ->maxSize(2048)
                        ->disk('public')
                        ->directory(self::UPLOAD_DIRECTORY)
                        // The original name is kept so the file can be recognised, with a suffix so no file is replaced.
                        ->getUploadedFileNameForStorageUsing(fn (TemporaryUploadedFile $file): string => sprintf(
                            '%s-%s.%s',
                            Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'anh',
                            Str::lower(Str::random(6)),
                            $file->guessExtension(),
                        )),
                ])
                ->action(function (): void {
                    $this->flushCachedTableRecords();

                    Notification::make()->title('Đã tải lên')->success()->send();
                }),
        ];
    }

    /**
     * Usage is checked again here, because a file may have been put to use since the page was shown.
     *
     * @param  list<string>  $paths
     */
    private function deleteUnused(array $paths): void
    {
        $files = UploadedFiles::all()->only($paths);
        $unused = $files->where('usages', [])->keys()->all();

        Storage::disk('public')->delete($unused);
        $this->flushCachedTableRecords();

        $kept = $files->count() - count($unused);

        Notification::make()
            ->title('Đã xóa '.count($unused).' tệp'.($kept > 0 ? ", giữ lại {$kept} tệp đang dùng" : ''))
            ->success()
            ->send();
    }
}

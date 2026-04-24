<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PembelianResource\Pages;
use App\Filament\Resources\PembelianResource\RelationManagers;
use App\Models\Pembelian;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

// tambahan
use Filament\Forms\Components\Wizard;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Repeater;
use Filament\Tables\Columns\TextColumn;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Forms\Components\Hidden;
use Filament\Tables\Filters\SelectFilter;

// model
use App\Models\Supplier;
use App\Models\Barang;
use App\Models\PembayaranPembelian;
use App\Models\PembelianBarang;

// DB
use Illuminate\Support\Facades\DB;

class PembelianResource extends Resource
{
    protected static ?string $model = Pembelian::class;

    protected static ?string $navigationIcon = 'heroicon-o-shopping-bag';

    // merubah nama label menjadi Pembelian
    protected static ?string $navigationLabel = 'Pembelian';

    // tambahan buat grup transaksi
    protected static ?string $navigationGroup = 'Transaksi';

    public static function canViewAny(): bool
    {
        return true;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Wizard::make([
                    Wizard\Step::make('Pesanan')
                        ->schema([
                            Forms\Components\Section::make('Faktur')
                                ->icon('heroicon-m-document-duplicate')
                                ->schema([
                                    TextInput::make('no_faktur')
                                        ->default(fn () => Pembelian::getKodeFaktur())
                                        ->label('Nomor Faktur')
                                        ->required()
                                        ->readonly(),

                                    DateTimePicker::make('tgl')
                                        ->label('Tanggal')
                                        ->default(now())
                                        ->required(),

                                    Select::make('supplier_id')
                                        ->label('Supplier')
                                        ->options(Supplier::pluck('nama_supplier', 'id')->toArray())
                                        ->required()
                                        ->searchable()
                                        ->preload()
                                        ->placeholder('Pilih Supplier'),

                                    TextInput::make('tagihan')
                                        ->default(0)
                                        ->hidden(),

                                    TextInput::make('status')
                                        ->default('pesan')
                                        ->hidden(),
                                ])
                                ->collapsible()
                                ->columns(3),
                        ]),

                    Wizard\Step::make('Pilih Barang')
                        ->schema([
                            Repeater::make('items')
                                ->relationship('pembelianBarang')
                                ->schema([
                                    Select::make('barang_id')
                                        ->label('Barang')
                                        ->options(Barang::pluck('nama_barang', 'id')->toArray())
                                        ->required()
                                        ->disableOptionsWhenSelectedInSiblingRepeaterItems()
                                        ->reactive()
                                        ->searchable()
                                        ->placeholder('Pilih Barang')
                                        ->afterStateUpdated(function ($state, callable $set) {
                                            $barang = Barang::find($state);

                                            $set('harga_beli', $barang ? $barang->harga_barang : 0);
                                        }),

                                    TextInput::make('harga_beli')
                                        ->label('Harga Beli')
                                        ->numeric()
                                        ->required()
                                        ->dehydrated(),

                                    TextInput::make('jml')
                                        ->label('Jumlah')
                                        ->default(1)
                                        ->numeric()
                                        ->reactive()
                                        ->live()
                                        ->required(),

                                    DatePicker::make('tgl')
                                        ->label('Tanggal')
                                        ->default(today())
                                        ->required(),
                                ])
                                ->columns([
                                    'md' => 4,
                                ])
                                ->addable()
                                ->deletable()
                                ->reorderable()
                                ->createItemButtonLabel('Tambah Item')
                                ->minItems(1)
                                ->required(),

                            Forms\Components\Actions::make([
                                Forms\Components\Actions\Action::make('Simpan Sementara')
                                    ->action(function ($get) {
                                        $pembelian = Pembelian::updateOrCreate(
                                            ['no_faktur' => $get('no_faktur')],
                                            [
                                                'tgl' => $get('tgl'),
                                                'supplier_id' => $get('supplier_id'),
                                                'status' => 'pesan',
                                                'tagihan' => 0,
                                            ]
                                        );

                                        // Simpan data barang pembelian
                                        foreach ($get('items') as $item) {
                                            PembelianBarang::updateOrCreate(
                                                [
                                                    'pembelian_id' => $pembelian->id,
                                                    'barang_id' => $item['barang_id'],
                                                ],
                                                [
                                                    'harga_beli' => $item['harga_beli'],
                                                    'jml' => $item['jml'],
                                                    'tgl' => $item['tgl'],
                                                ]
                                            );

                                            // Tambah stok barang karena ini transaksi pembelian
                                            $barang = Barang::find($item['barang_id']);

                                            if ($barang) {
                                                $barang->increment('stok', $item['jml']);
                                            }
                                        }

                                        // Hitung total tagihan pembelian
                                        $totalTagihan = PembelianBarang::where('pembelian_id', $pembelian->id)
                                            ->sum(DB::raw('harga_beli * jml'));

                                        // Update tagihan di tabel pembelian
                                        $pembelian->update([
                                            'tagihan' => $totalTagihan,
                                        ]);
                                    })
                                    ->label('Proses')
                                    ->color('primary'),
                            ]),
                        ]),

                    Wizard\Step::make('Pembayaran')
                        ->schema([
                            Placeholder::make('Tabel Pembayaran')
                                ->content(fn (Get $get) => view('filament.components.pembelian-table', [
                                    'pembelians' => Pembelian::where('no_faktur', $get('no_faktur'))->get(),
                                ])),
                        ]),
                ])->columnSpan(3),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('no_faktur')
                    ->label('No Faktur')
                    ->searchable(),

                TextColumn::make('supplier.nama_supplier')
                    ->label('Nama Supplier')
                    ->sortable()
                    ->searchable(),

                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'bayar' => 'success',
                        'pesan' => 'warning',
                        default => 'gray',
                    }),

                TextColumn::make('tagihan')
                    ->label('Tagihan')
                    ->formatStateUsing(fn (string|int|null $state): string => rupiah($state))
                    ->sortable()
                    ->alignment('end'),

                TextColumn::make('created_at')
                    ->label('Tanggal')
                    ->dateTime(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Filter Status')
                    ->options([
                        'pesan' => 'Pemesanan',
                        'bayar' => 'Pembayaran',
                    ])
                    ->searchable()
                    ->preload(),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPembelians::route('/'),
            'create' => Pages\CreatePembelian::route('/create'),
            'edit' => Pages\EditPembelian::route('/{record}/edit'),
        ];
    }
}
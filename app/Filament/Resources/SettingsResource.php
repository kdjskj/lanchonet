<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SettingsResource\Pages;
use App\Filament\Resources\SettingsResource\RelationManagers;
use App\Models\Settings;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class SettingsResource extends Resource
{
    protected static ?string $model = Settings::class;

    protected static ?string $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static ?string $navigationLabel = 'Configurações';

    protected static ?string $modelLabel = 'Configuração';

    protected static ?string $pluralModelLabel = 'Configurações';

    protected static ?string $navigationGroup = 'Sistema';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Informações do Site')
                    ->schema([
                        Forms\Components\TextInput::make('site_name')
                            ->label('Nome do Site')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\FileUpload::make('site_logo')
                            ->label('Logo do Site')
                            ->image()
                            ->directory("settings"),
                        Forms\Components\FileUpload::make("cover_image")
                            ->label("Imagem de Capa")
                            ->image()
                            ->directory("settings"),
                        Forms\Components\FileUpload::make("profile_image")
                            ->label("Imagem de Perfil")
                            ->image()
                            ->directory("settings"),
                        Forms\Components\TimePicker::make("opening_time")
                            ->label("Horário de Abertura")
                            ->required(),
                        Forms\Components\TimePicker::make("closing_time")
                            ->label("Horário de Fechamento")
                            ->required(),
                        Forms\Components\TextInput::make('whatsapp_phone')
                            ->label('Telefone WhatsApp')
                            ->required()
                            ->maxLength(255),

                    ])
                    ->columns(2),
                Forms\Components\Section::make("Configurações do Bot WhatsApp")
                    ->schema([
                        Forms\Components\TextInput::make("twilio_sid")
                            ->label("Twilio SID")
                            ->maxLength(255),
                        Forms\Components\TextInput::make("twilio_auth_token")
                            ->label("Twilio Auth Token")
                            ->maxLength(255),
                        Forms\Components\TextInput::make("twilio_whatsapp_number")
                            ->label("Número WhatsApp Twilio")
                            ->maxLength(255),
                    ])
                    ->columns(1),
                Forms\Components\Section::make("Mensagens Automáticas")
                    ->schema([
                        Forms\Components\Textarea::make('automatic_messages')
                            ->label('Mensagens Automáticas')
                            ->required()
                            ->rows(5),
                    ]),
                Forms\Components\Section::make('Configurações de Funcionalidades')
                    ->schema([
                        Forms\Components\Toggle::make('show_opening_hours_warning')
                            ->label('Exibir Aviso de Horário de Funcionamento')
                            ->default(true),
                        Forms\Components\Toggle::make('whatsapp_bot_enabled')
                            ->label('Bot WhatsApp Ativado')
                            ->default(true),
                        Forms\Components\Toggle::make('loyalty_program_enabled')
                            ->label('Programa de Fidelidade Ativado')
                            ->default(true),
                    ])
                    ->columns(3),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('site_name')
                    ->label('Nome do Site')
                    ->searchable(),
                Tables\Columns\ImageColumn::make("site_logo")
                    ->label("Logo"),
                Tables\Columns\ImageColumn::make("cover_image")
                    ->label("Capa"),
                Tables\Columns\ImageColumn::make("profile_image")
                    ->label("Perfil"),
                Tables\Columns\TextColumn::make("whatsapp_phone")
                    ->label("WhatsApp"),
                Tables\Columns\TextColumn::make("opening_time")
                    ->label("Abre às")
                    ->time("H:i"),
                Tables\Columns\TextColumn::make("closing_time")
                    ->label("Fecha às")
                    ->time("H:i"),
                Tables\Columns\IconColumn::make('whatsapp_bot_enabled')
                    ->label('Bot WhatsApp')
                    ->boolean(),
                Tables\Columns\IconColumn::make('loyalty_program_enabled')
                    ->label('Fidelidade')
                    ->boolean(),
                Tables\Columns\TextColumn::make('updated_at')
                    ->label('Atualizado em')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                //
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
            'index' => Pages\ListSettings::route('/'),
            'create' => Pages\CreateSettings::route('/create'),
            'edit' => Pages\EditSettings::route('/{record}/edit'),
        ];
    }
}

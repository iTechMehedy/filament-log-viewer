<?php

declare(strict_types=1);

namespace Boquizo\FilamentLogViewer\Actions;

use Boquizo\FilamentLogViewer\Actions\Concerns\ResolvesLogRecord;
use Boquizo\FilamentLogViewer\FilamentLogViewerPlugin;
use Boquizo\FilamentLogViewer\Pages\ListLogs;
use Boquizo\FilamentLogViewer\Pages\ViewLog;
use Boquizo\FilamentLogViewer\UseCases\ParseDateUseCase;
use Exception;
use Filament\Actions\DeleteAction as FilamentDeleteAction;
use Filament\Support\Icons\Heroicon;

class DeleteAction
{
    use ResolvesLogRecord;

    public static function make(
        bool $withTooltip = false,
    ): FilamentDeleteAction {
        $action = FilamentDeleteAction::make()
            ->hiddenLabel()
            ->button()
            ->hidden(static fn (): bool => FilamentLogViewerPlugin::get()->isReadOnly())
            ->label(__('filament-log-viewer::log.table.actions.delete.label'))
            ->modalHeading(self::getTitle(...))
            ->color('danger')
            ->successNotificationTitle(
                __('filament-log-viewer::log.table.actions.delete.success'),
            )
            ->failureNotificationTitle(
                __('filament-log-viewer::log.table.actions.delete.error'),
            )
            ->icon(Heroicon::Trash)
            ->requiresConfirmation()
            ->action(self::getAction(...))
            // I have to set this manually because the default is not working
            ->successRedirectUrl(ListLogs::getUrl());

        if ($withTooltip) {
            $action->tooltip(self::getTitle(...));
        }

        return $action;
    }

    private static function getTitle(
        FilamentDeleteAction $action,
        ViewLog | ListLogs $livewire,
    ): string {
        $date = self::resolveLogDate($action, $livewire);

        return __('filament-log-viewer::log.table.actions.delete.label', [
            'log' => ParseDateUseCase::execute($date),
        ]);
    }

    private static function getAction(
        FilamentDeleteAction $action,
        ViewLog | ListLogs $livewire,
    ): void {
        if (FilamentLogViewerPlugin::get()->isReadOnly()) {
            $action->failure();

            return;
        }

        try {
            FilamentLogViewerPlugin::get()->deleteLog(
                self::resolveLogDate($action, $livewire),
            );
        } catch (Exception) {
            $action->failure();
        }
    }
}

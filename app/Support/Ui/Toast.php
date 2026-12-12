<?php

namespace App\Support\Ui;

/**
 * Queues a toast for the next page load (after a redirect). Messages are rendered as plain text by the browser.
 * For toasts without a redirect use $dispatch('toast', {...}) in Alpine or $this->dispatch('toast', ...) in Livewire.
 */
final class Toast
{
    public static function success(string $message, ?string $title = null): void
    {
        self::push('success', $message, $title);
    }

    public static function error(string $message, ?string $title = null, bool $sticky = false): void
    {
        self::push('error', $message, $title, $sticky);
    }

    public static function warning(string $message, ?string $title = null): void
    {
        self::push('warning', $message, $title);
    }

    public static function info(string $message, ?string $title = null): void
    {
        self::push('info', $message, $title);
    }

    private static function push(string $type, string $message, ?string $title, bool $sticky = false): void
    {
        $queue = array_values((array) session('toast', []));
        $queue[] = ['type' => $type, 'message' => $message, 'title' => $title, 'sticky' => $sticky];

        session()->flash('toast', array_slice($queue, -4));
    }
}
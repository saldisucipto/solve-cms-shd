<?php

namespace App\Services\Deployment;

use App\Core\Exceptions\DeploymentException;

final class StorageLinkManager
{
    public function ensure(DeploymentPlan $plan, bool $dryRun = false): string
    {
        if ($plan->symlinkPath === null || $plan->symlinkTarget === null) {
            return 'skipped';
        }

        $link = $plan->symlinkPath;
        $target = $plan->symlinkTarget;

        if (is_link($link)) {
            $resolved = realpath($link);
            $current = readlink($link);

            if ($resolved === $target || $current === $target) {
                return 'exists';
            }

            throw new DeploymentException(
                'The existing storage link "'.$link.'" points to "'.$current.'" instead of "'.$target.'". Remove it manually before deploying.'
            );
        }

        if (file_exists($link)) {
            throw new DeploymentException(
                '"'.$link.'" already exists and is not a symlink. Remove or rename it before deploying; it was left untouched.'
            );
        }

        if (! is_dir($target)) {
            throw new DeploymentException('The storage public directory does not exist: '.$target);
        }

        if ($dryRun) {
            return 'planned';
        }

        if (! function_exists('symlink')) {
            throw new DeploymentException(
                'Symlinks are not supported by this PHP installation. Disable the storage link or create it manually.'
            );
        }

        $error = null;

        set_error_handler(function (int $severity, string $message) use (&$error): bool {
            $error = $message;

            return true;
        });

        try {
            $created = symlink($target, $link);
        } finally {
            restore_error_handler();
        }

        if ($created === false || $error !== null) {
            throw new DeploymentException(
                'Unable to create the storage symlink "'.$link.'". The hosting may disable symlinks or restrict open_basedir.'
                .($error !== null ? ' '.$error : '')
            );
        }

        clearstatcache(true, $link);

        if (! is_link($link)) {
            throw new DeploymentException('The storage symlink could not be verified: '.$link);
        }

        return 'created';
    }
}

<?php

/**
 * Validate Release Readiness
 *
 * Ensures:
 * 1. CHANGELOG.md exists and contains current version
 * 2. composer.json version matches CHANGELOG.md latest version
 * 3. VERSION file (if exists) matches composer.json
 */
$errors = [];
$warnings = [];

// 1. Check composer.json exists and parse version
if (! file_exists('composer.json')) {
    $errors[] = 'composer.json not found';
} else {
    $composerContent = json_decode(file_get_contents('composer.json'), true);
    $composerVersion = $composerContent['version'] ?? null;

    if (! $composerVersion) {
        $errors[] = 'Version not found in composer.json';
    }
}

// 2. Check CHANGELOG.md exists and contains version
if (! file_exists('CHANGELOG.md')) {
    $errors[] = 'CHANGELOG.md not found';
} else {
    $changelogContent = file_get_contents('CHANGELOG.md');

    if (empty($changelogContent)) {
        $errors[] = 'CHANGELOG.md is empty';
    } else {
        // Extract first version pattern from CHANGELOG
        if (preg_match('/^##\s+(\d+\.\d+\.\d+)/m', $changelogContent, $matches)) {
            $changelogVersion = $matches[1];

            if (isset($composerVersion) && $changelogVersion !== $composerVersion) {
                $errors[] = "Version mismatch: composer.json has $composerVersion, CHANGELOG.md has $changelogVersion";
            }
        } else {
            $errors[] = 'Could not parse version from CHANGELOG.md (expected format: ## X.Y.Z)';
        }
    }
}

// 3. Optional: Check VERSION file if it exists
if (file_exists('VERSION')) {
    $versionFileContent = trim(file_get_contents('VERSION'));

    if (isset($composerVersion) && $versionFileContent !== $composerVersion) {
        $errors[] = "Version mismatch: composer.json has $composerVersion, VERSION file has $versionFileContent";
    }
}

// Output results
echo "\n═══════════════════════════════════════════════════════════════\n";
echo "  Release Validation Report\n";
echo "═══════════════════════════════════════════════════════════════\n\n";

if (! empty($errors)) {
    echo "❌ ERRORS FOUND:\n";
    foreach ($errors as $error) {
        echo "   • $error\n";
    }
    echo "\n";
    exit(1);
}

if (! empty($warnings)) {
    echo "⚠️  WARNINGS:\n";
    foreach ($warnings as $warning) {
        echo "   • $warning\n";
    }
    echo "\n";
}

echo "✅ Release validation passed!\n";
if (isset($composerVersion)) {
    echo "   Version: $composerVersion\n";
}
echo "   All artifacts are consistent and ready for publication.\n\n";
exit(0);
